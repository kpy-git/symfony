<?php

namespace App\Finance\Presentation;

use App\Finance\Domain\DistrivetInvoice;
use App\Finance\Domain\DistrivetInvoiceFactory;
use App\Finance\Infrastructure\Persistence\Doctrine\Model\DistrivetOrderInvoice;
use App\Shared\Domain\Exception\KpyException;
use App\Shared\Domain\Service\DistrivetAPIClient;
use App\Shared\Domain\Service\JsonResponseGenerator;
use App\Shared\Domain\Service\Policy\Context\RequestPolicyContext;
use App\Shared\Domain\Service\Policy\MandatoryParamsRequestPolicy;
use App\Shared\Domain\Service\Policy\RequestPolicy;
use App\Shared\Infrastructure\Persistence\AquaOperationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

#[Route('/finance/invoices/distrivet', name: 'finance_invoices_distrivet_')]
#[IsGranted('ROLE_FINANCE')]
class DistrivetInvoicesController extends AbstractController
{
    public function __construct(
        private readonly JsonResponseGenerator   $jsonResponseGenerator,
        private readonly DistrivetAPIClient      $distrivetAPIClient,
        private readonly EntityManagerInterface  $entityManager,
        private readonly DistrivetInvoiceFactory $distrivetInvoiceFactory,
        #[Target('finance.distrivet_invoices.cache')]
        private readonly CacheInterface          $cache,
    )
    {
    }

    #[Route(name: 'index', methods: 'GET')]
    public function index(): Response
    {
        return $this->render('finance/invoces/index.html.twig');
    }

    #[Route('/invoice/{invoiceNumber}', name: 'invoice_download', methods: ['GET'])]
    public function getInvoice(string $invoiceNumber): Response
    {
        try {

            $invoice = $this->cache->get($invoiceNumber, function (ItemInterface $item) use ($invoiceNumber) {
                $item->expiresAfter(3600);

                $response = $this->distrivetAPIClient->getInvoice($invoiceNumber);

                return $this->distrivetInvoiceFactory->fromDistrivetResponse($response);
            });

            $invoiceOrder = $this->entityManager->getRepository(DistrivetOrderInvoice::class)->findOneBy([
                'invoiceNumber' => $invoiceNumber,
            ]);

            if (!$invoiceOrder) {
                $invoiceOrder = new DistrivetOrderInvoice()
                    ->setOrderId($invoice->getOrderId())
                    ->setInvoiceNumber($invoiceNumber)
                    ->setInvoiceDate($invoice->getOperationDate());

                $this->entityManager->persist($invoiceOrder);
                $this->entityManager->flush();
            }


            return $this->jsonResponseGenerator->success([
                'html' => $this->renderView('finance/invoces/_invoice.html.twig', [
                    'invoice' => $invoice,
                    'message' => $invoiceOrder->isRegistered() ? 'La factura ya está creada en AQUA' : ''
                ])
            ]);

        } catch (KpyException $exception) {
            return $this->jsonResponseGenerator->fromException($exception);
        }
    }

    #[Route('/invoice', name: 'invoice_create', methods: ['POST'])]
    public function createInvoice(
        Request                         $request,
        MandatoryParamsRequestPolicy    $policy,
        AquaOperationRepository         $aquaOperationRepository,
    ): JsonResponse
    {
        try {
            $policy->apply(new RequestPolicyContext($request, [
                RequestPolicy::MANDATORY_PARAMS => ['invoice_number']
            ]));

            $invoiceNumber = $request->getPayload()->get('invoice_number');

            /** @var DistrivetInvoice $invoice */
            $invoice = $this->cache->get($invoiceNumber, function (ItemInterface $item) use ($invoiceNumber) {
                $item->expiresAfter(300);
                $response = $this->distrivetAPIClient->getInvoice($invoiceNumber);
                return $this->distrivetInvoiceFactory->fromDistrivetResponse($response);
            });

            $aquaOperationRepository->save($invoice);

            $invoiceOrder = $this->entityManager
                ->getRepository(DistrivetOrderInvoice::class)
                ->findOneBy(['invoiceNumber' => $invoiceNumber]);

            // nunca debería ocurrir, pero por si las moscas...
            if (!$invoiceOrder) {
                $invoiceOrder = new DistrivetOrderInvoice()
                    ->setOrderId($invoice->getOrderId())
                    ->setInvoiceNumber($invoiceNumber)
                    ->setInvoiceDate($invoice->getOperationDate());
            }

            $invoiceOrder->setRegistered(true);

            $this->entityManager->flush();

            $this->cache->delete($invoiceNumber);

            return $this->jsonResponseGenerator->success();

        } catch (KpyException $exception) {
            return $this->jsonResponseGenerator->fromException($exception);
        }
    }
}
