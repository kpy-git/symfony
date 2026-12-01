<?php

namespace App\Warehouse\Command;

use App\Shared\Infrastructure\Database\DatabaseInterface;

readonly class ProposalRemoveProductCommand implements CommandInterface
{

    public function __construct(private DatabaseInterface $aquaDatabase)
    {
    }

    public function getName(): string
    {
        return 'kpy.warehouse.command.proposal_remove_product';
    }

    public function execute(array $params = []): bool
    {
        return $this->aquaDatabase->execute("DELETE FROM DATKPYPREBUY03 WHERE CODIGO='{$params['sku']}'");
    }
}
