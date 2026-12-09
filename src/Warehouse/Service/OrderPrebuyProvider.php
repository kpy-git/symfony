<?php

namespace App\Warehouse\Service;

use App\Shared\Bus\Command\KpyCommandNotFoundException;
use App\Shared\Domain\Service\UrlGenerator;
use App\Shared\Domain\ValueObject\ProductCode;
use App\Warehouse\Command\CommandBus;
use App\Warehouse\Query\QueryBus;

readonly class OrderPrebuyProvider
{
    public function __construct(
        private QueryBus $queryBus,
        private CommandBus $commandBus,
        private UrlGenerator $urlGenerator,
        private int $ownershipWarehouse
    )
    {
    }

    public function getOrdersPendingConfirmationList(): array
    {
        $results = $this->queryBus->fetch('kpy.warehouse.query.prebuy_orders_list');

        if (empty($results)) {
            return [];
        }

        return array_map(static function (array $row): array {
            return [
                'order_id' => (int)$row['PEDIDO'],
                'date' => substr($row['FECHA'], 0, strpos($row['FECHA'], " ") + 1) . $row['HORA'],
                'operation' => (int)$row['NUMERO'],
            ];
        }, $results);
    }

    public function getProductsByOperation(int $operation): array
    {
        return array_map( function (array $row): array {
            return [
                'sku' => $row['SKU'],
                'name' => ucwords(mb_strtolower($row['PRODUCTO'])),
                'brand' => ucwords(mb_strtolower($row['MARCA'])),
                'units' => (int)$row['UNIDADES'],
                'stock' => max(0, (int)$row['UNIDADES'] + (int)$row['STOCK']),
                'stock_class' => $this->getStockClass((int)$row['UNIDADES'], (int)$row['UNIDADES'] + (int)$row['STOCK']),
                'url' => $this->urlGenerator->generateProductLink(ProductCode::fromSKU($row['SKU']))
            ];
        }, $this->queryBus->fetch('kpy.warehouse.query.prebuy_order_products', [
            'operation' => $operation
        ]));
    }

    private function getStockClass(int $units, int $stock): string
    {
        return match (true) {
            $stock >= $units => 'is-sufficient',
            $stock > 0 && $units - $stock < 0 => 'is-low',
            default => 'is-unavailable',
        };
    }

    public function getRetrievableOrders(): array
    {
        $pendingOrders = $this->queryBus->fetch('kpy.warehouse.query.pending_orders_kompychinales', [
            'state' => $this->ownershipWarehouse,
            'after' => date('Y-m-d', strtotime('-90 days')) . ' 00:00:00'
        ]);

        $pendingReviewOrders = array_map(
            static fn($row): int => (int)$row['PEDIDO'],
            $this->queryBus->fetch('kpy.warehouse.query.prebuy_orders_list') ?: []);

        $ordersWithOrderBuy = $this->queryBus->fetch('kpy.warehouse.query.prebuy_orders_with_order_buy');

        $retrievableOrders = [];

        foreach ($pendingOrders as $order) {
            if (in_array($order['id_order'], $pendingReviewOrders, true)
                || in_array((string)$order['id_order'], $ordersWithOrderBuy, true)
            ) {
                continue;
            }

            $retrievableOrders[] = $order;
        }

        return $retrievableOrders;
    }

    /**
     * @throws KpyCommandNotFoundException
     */
    public function retrieveOrder(int $orderId): void
    {
        $this->commandBus->execute('kpy.warehouse.command.prebuy_retrieve_order', [
            'order' => $orderId
        ]);
    }
}
