<?php

namespace App\Warehouse\Query;

use App\Shared\Infrastructure\Database\DatabaseInterface;

readonly class PendingOrderKompyChinalesQuery implements QueryInterface
{
    public function __construct(private DatabaseInterface $kompyDatabase)
    {
    }

    public function getName(): string
    {
        return 'kpy.warehouse.query.pending_orders_kompychinales';
    }

    public function fetch(array $params = []): array
    {
        $sql = "select id_order, date_add
            from ps_orders
            where current_state = {$params['state']}";

        if (isset($params['after'])) {
            $sql .= " and date_add > '{$params['after']}' ";
        }

        $sql .= " order by date_add desc";

        return $this->kompyDatabase->execute($sql);
    }
}
