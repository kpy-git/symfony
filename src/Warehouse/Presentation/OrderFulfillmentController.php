<?php

namespace App\Warehouse\Presentation;

use App\Shared\Domain\Exception\KpyException;
use App\Shared\Domain\Service\JsonResponseGenerator;
use App\Shared\Domain\Service\OrderReadyToShipUpdater;
use App\Shared\Domain\Service\Policy\Context\RequestPolicyContext;
use App\Shared\Domain\Service\Policy\MandatoryParamsRequestPolicy;
use App\Shared\Domain\Service\Policy\RequestPolicy;
use App\Warehouse\Application\ShipmentGenerator;
use App\Warehouse\Domain\OrderFactory;
use App\Warehouse\Domain\OrderTrackerUpdater;
use App\Warehouse\Domain\WarehouseFactory;
use App\Warehouse\Infrastructure\Persistence\Doctrine\Model\OrderNote;
use App\Warehouse\Infrastructure\Persistence\Doctrine\Model\ShipmentEntity;
use App\Warehouse\Infrastructure\Persistence\Doctrine\Model\Warehouse;
use App\Warehouse\Infrastructure\Persistence\PrinterConfigRepository;
use App\Warehouse\Infrastructure\Persistence\Repository\ShipmentManifestRepository;
use App\Warehouse\Query\QueryBus;
use App\Warehouse\Service\ManifestGenerator;
use App\Warehouse\Service\PendingOrdersExporter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

#[Route(host: 'warehouse.%kpy.base_domain%', name: 'warehouse_')]
final class OrderFulfillmentController extends AbstractController
{
    public function __construct(
        private readonly QueryBus               $queryBus,
        private readonly JsonResponseGenerator  $jsonResponseGenerator,
        private readonly EntityManagerInterface $entityManager
    )
    {
    }

    #[Route('/', name: 'fulfillment')]
    public function index(
        PrinterConfigRepository $printerConfigRepository
    ): Response
    {
        $user = $this->getUser();

        $pendingOrders = $this->queryBus->fetch('kpy.warehouse.query.pending_orders_kompychinales', [
            'state' => $user->getUserIdentifier() === 'kompy' ? (int)$_ENV['OWNERSHIP_WAREHOUSE_OS'] : (int)$_ENV['EVOLUTIONS_PETS_WAREHOUSE_OS'],
        ]);

        return $this->render('warehouse/fulfillment/index.html.twig', [
            'pendingOrders' => $pendingOrders,
            'printer_config' => $printerConfigRepository->getConfig($user->getUserIdentifier()),
            'warehouse' => $user->getUserIdentifier() === 'kompy' ? 'TIENDA' : 'EVOLUTION_PETS',
        ]);
    }

    #[Route('/ajaxOrderDetails', name: '_ajax_order_details', methods: ['GET'])]
    public function orderDetails(Request $request, OrderFactory $orderFactory): JsonResponse
    {
        try {
            $order = $orderFactory->from((int)$request->query->get('order'));

            return $this->jsonResponseGenerator->success([
                'html' => $this->renderView('warehouse/fulfillment/_order-detail.html.twig', [
                    'orderId' => $order->getOrderId(),
                    'orderDate' => $order->getOrderDate()->format('d/m/Y H:i'),
                    'address' => $order->getCustomer()->getAddressFormatted(),
                    'products' => $order->getProducts(),
                    'notes' => $order->getOrderNotes(),
                ])
            ]);

        } catch (KpyException $kpyException) {
            return $this->jsonResponseGenerator->fromException($kpyException);
        }
    }

    #[Route('/ajaxCreateShipment', name: '_ajax_create_shipment', methods: ['POST'])]
    public function createShipment(
        Request                 $request,
        OrderFactory            $orderFactory,
        ShipmentGenerator       $shipmentGenerator,
        OrderReadyToShipUpdater $orderReadyToShipUpdater,
    ): JsonResponse
    {
        try {
            $orderId = (int)$request->request->get('order');
            $parcels = (int)$request->request->get('parcels');

            $order = $orderFactory->from($orderId);

            $shipment = $shipmentGenerator->generateShipment($order, $parcels);
            $warehouse = $this->entityManager->getRepository(Warehouse::class)->findByNameOrFail(mb_strtoupper($request->request->get('warehouse')));

            $entity = new ShipmentEntity();
            $entity
                ->setOrderId($order->getOrderId())
                ->setTrackingNumber($shipment->getTrackingNumber())
                ->setLabel($shipment->getZpl())
                ->setParcels($parcels)
                ->setWarehouse($warehouse)
                ->setWeight($order->getWeight());

            $this->entityManager->persist($entity);
            $this->entityManager->flush();

            $orderReadyToShipUpdater->updateOrder($orderId, $shipment->getTrackingNumber());

            return $this->jsonResponseGenerator->success([
                'label' => $shipment->getZpl()
            ]);

        } catch (KpyException $kpyException) {
            return $this->jsonResponseGenerator->error($kpyException->getMessage());
        }
    }

    #[Route('/ajaxGetLabel', name: '_ajax_get_label', methods: ['GET'])]
    public function getLabel(Request $request): JsonResponse
    {
        $order = $request->query->get('order');

        /** @var ShipmentEntity $shipmentEntity */
        $shipmentEntity = $this->entityManager->getRepository(ShipmentEntity::class)->findBy(['orderId' => $order]);

        return $this->jsonResponseGenerator->success([
            'label' => $shipmentEntity->getLabel(),
        ]);
    }

    #[Route('/sing-print', name: '_sign_print', methods: ['POST'])]
    public function signPrint(
        Request $request,
        #[Autowire('%env(resolve:QZ_PRIVATE_KEY_PATH)%')]
        string  $privateKeyPath
    ): Response
    {
        // 1. Obtener el 'toSign' que envía QZ Tray en el cuerpo de la petición
        $toSign = $request->getContent();

        if (empty($toSign)) {
            return new Response('No content to sign', Response::HTTP_BAD_REQUEST);
        }

        // 2. Verificar que la clave privada existe
        if (!file_exists($privateKeyPath)) {
            return new Response('Private key file not found', Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        // 3. Leer la clave privada
        $privateKeyContent = file_get_contents($privateKeyPath);
        $privateKey = openssl_pkey_get_private($privateKeyContent);

        if (!$privateKey) {
            return new Response('Invalid private key format', Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        // 4. Firmar el contenido con SHA512
        $signature = '';
        $success = openssl_sign($toSign, $signature, $privateKey, OPENSSL_ALGO_SHA512);

        if (!$success) {
            return new Response('Signing failed', Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        // 5. Retornar la firma codificada en Base64 con tipo de contenido text/plain
        return new Response(
            base64_encode($signature),
            Response::HTTP_OK,
            ['Content-Type' => 'text/plain']
        );
    }

    #[Route('/tracking/{tracking}', name: '_tracking', methods: ['GET'])]
    public function trackingTest(string $tracking, OrderTrackerUpdater $orderTrackerUpdater): JsonResponse
    {
        return $this->jsonResponseGenerator->success([
            'tracking' => $orderTrackerUpdater->getHistoryByTrackingNumber($tracking),
        ]);
    }

    #[Route('/tracking/order/{order}', name: '_order_tracking', methods: ['GET'])]
    public function trackingOrderTest(int $order, OrderTrackerUpdater $orderTrackerUpdater): JsonResponse
    {
        $orderTrackerUpdater->updateHistoryByOrder($order);

        return $this->jsonResponseGenerator->success();
    }

    #[Route('/manifest', name: '_manifest', methods: ['POST'])]
    public function manifest(
        ShipmentManifestRepository $shipmentManifestRepository,
        ManifestGenerator          $manifestGenerator,
        Request                    $request,
    ): Response
    {
        try {
            $shipments = $shipmentManifestRepository->findAllTodayShipmentsByWarehouseName($request->request->get('warehouse'));

            return new Response(
                $manifestGenerator->generateManifest($shipments, new \DateTimeImmutable()),
                Response::HTTP_OK,
                [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'attachment; filename="manifiesto_' . date(DATE_ATOM) . '.pdf"',
                    'Cache-Control' => 'private, no-store',
                ]
            );

        } catch (KpyException $kpyException) {
            return $this->jsonResponseGenerator->error($kpyException->getMessage());
        }
    }

    #[Route('/note', name: 'fulfillment_note_add', methods: ['POST'])]
    public function saveNote(
        Request                      $request,
        MandatoryParamsRequestPolicy $policy,
    ): JsonResponse
    {
        try {
            $policy->apply(new RequestPolicyContext($request, [
                RequestPolicy::MANDATORY_PARAMS => ['order_id', 'note'],
            ]));

            $payload = $request->getPayload()->all();

            $orderNote = new OrderNote();
            $orderNote
                ->setOrderId($payload['order_id'])
                ->setText($payload['note']);

            $this->entityManager->persist($orderNote);
            $this->entityManager->flush();

            return $this->jsonResponseGenerator->success([
                'id_note' => $orderNote->getId(),
            ]);

        } catch (KpyException $kpyException) {
            return $this->jsonResponseGenerator->fromException($kpyException);
        }
    }

    #[Route('/note/{id}', name: 'fulfillment_note_delete', requirements: ['id' => Requirement::DIGITS], methods: ['DELETE'])]
    public function deleteNote(OrderNote $note): JsonResponse
    {
        try {
            $this->entityManager->remove($note);
            $this->entityManager->flush();

            return $this->jsonResponseGenerator->success();

        } catch (KpyException $kpyException) {
            return $this->jsonResponseGenerator->fromException($kpyException);
        }
    }

    #[Route('/exportPending/{warehouseName}', name: 'export_pending_orders')]
    public function exportDetails(
        string           $warehouseName,
        WarehouseFactory $warehouseFactory,
        PendingOrdersExporter $exporter
    ): Response
    {
        try {
            $warehouse = $warehouseFactory->createFrom($warehouseName);

            $response = new BinaryFileResponse($exporter->exportToXls($warehouse->getPendingOrders()));

            $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, 'pedidos.xls');

            $response->deleteFileAfterSend();

            return $response;

        } catch (KpyException $kpyException) {
            return $this->jsonResponseGenerator->fromException($kpyException);
        }
    }
}
