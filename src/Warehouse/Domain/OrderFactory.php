<?php

namespace App\Warehouse\Domain;

use App\Shared\Bus\Query\KpyQueryNotFoundException;
use App\Shared\Domain\ValueObject\ProductCode;
use App\Warehouse\Domain\ValueObject\Order;
use App\Warehouse\Domain\ValueObject\OrderCustomer;
use App\Warehouse\Domain\ValueObject\OrderProduct;
use App\Warehouse\Infrastructure\Persistence\Doctrine\Model\OrderNote;
use App\Warehouse\Infrastructure\Persistence\Doctrine\Model\OrderSupplierProduct;
use App\Warehouse\Query\QueryBus;
use Doctrine\ORM\EntityManagerInterface;

readonly class OrderFactory
{
    public function __construct(
        private QueryBus               $queryBus,
        private EntityManagerInterface $entityManager,
    )
    {
    }

    /**
     * @throws KpyQueryNotFoundException
     */
    public function from(int $orderId): Order
    {
        $header = $this->queryBus->fetch('kpy.warehouse.query.order_header', ['id_order' => $orderId]);

        $customer = new OrderCustomer(
            $header['name'],
            $header['email'],
            $header['phone'],
            $header['address'],
            $header['city'],
            $header['state'],
            $header['postcode'],
            $header['country'],
        );

        $order = new Order(
            $orderId,
            \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $header['date_add']),
            $customer,
        );

        if ($header['crm'] > 0) {
            $order->setCRM($header['crm']);
        }

        if (!empty(trim($header['notes']))) {
            $order->setNotes($header['notes']);
        }

        $lines = $this->queryBus->fetch('kpy.warehouse.query.order_products', ['id_order' => $orderId]);
        $orderSupplierProducts = $this->entityManager->getRepository(OrderSupplierProduct::class)->findBy([
            'orderId' => $orderId,
        ]);

        foreach ($lines as $line) {
            $orderSupplier = '';
            /** @var OrderSupplierProduct $orderSupplierProduct */
            foreach ($orderSupplierProducts as $orderSupplierProduct) {
                if ($orderSupplierProduct->getProductId() === $line['id_product']
                    && $orderSupplierProduct->getProductAttributeId() === $line['id_product_attribute']) {
                    $orderSupplier = $orderSupplierProduct->getOrderSupplier() . ' | ' . $orderSupplierProduct->getOrderSupplierDate()->format('d/m/Y');
                    break;
                }
            }

            $order->addProduct(new OrderProduct(
                ProductCode::from($line['id_product'], $line['id_product_attribute']),
                $line['name'],
                $line['quantity'],
                $line['ean'] ?? '',
                $line['weight'],
                $orderSupplier,
            ));
        }

        $notes = $this->entityManager->getRepository(OrderNote::class)->findBy(['orderId' => $orderId]);

        if (!empty($notes)) {
            $order->setOrderNotes($notes);
        }
        return $order;
    }
}
