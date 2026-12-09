<?php

namespace App\Warehouse\Query;

use App\Shared\Infrastructure\Database\DatabaseInterface;

readonly class PrebuyOrdersWithOrderBuyQuery implements QueryInterface
{

    public function __construct(private DatabaseInterface $aquaDatabase)
    {
    }

    public function getName(): string
    {
        return 'kpy.warehouse.query.prebuy_orders_with_order_buy';
    }

    public function fetch(array $params = []): array
    {
        $sql = "SELECT RTRIM(PEDIDOS) AS PEDIDOS FROM DATKPYPREBUY03 where PEDIDOS <> ''";

        return array_unique(explode(',', array_reduce($this->aquaDatabase->execute($sql), static fn($carry, $row) => $carry . ($carry != '' ? ',' : '') . $row['PEDIDOS'], '')));
    }
}
