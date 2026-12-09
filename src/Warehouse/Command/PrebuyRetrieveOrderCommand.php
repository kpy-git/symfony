<?php

namespace App\Warehouse\Command;

use App\Shared\Infrastructure\Database\DatabaseInterface;

readonly class PrebuyRetrieveOrderCommand implements CommandInterface
{
    public function __construct(private DatabaseInterface $aquaDatabase)
    {
    }

    public function getName(): string
    {
        return 'kpy.warehouse.command.prebuy_retrieve_order';
    }

    public function execute(array $params = []): int
    {
        return $this->aquaDatabase->execute("INSERT INTO DATKPYORDERPENDSTOCK03 (PEDIDO) VALUES ('{$params['order']}') ");
    }
}
