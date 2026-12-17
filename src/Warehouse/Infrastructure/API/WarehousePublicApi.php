<?php

namespace App\Warehouse\Infrastructure\API;


use App\Shared\Domain\AquaOperationCustomer;
use App\Shared\Domain\Exception\KpyEntityNotFoundException;
use App\Shared\Domain\Exception\KpyProductNotFoundException;
use App\Shared\Infrastructure\Persistence\AquaSupplierRepository;
use App\Warehouse\Domain\ValueObject\DistrivetProduct;
use App\Warehouse\Infrastructure\Persistence\Repository\DistrivetProductRepository;
use App\Warehouse\Infrastructure\Persistence\Repository\WarehouseProductRepository;

readonly class WarehousePublicApi implements WarehousePublicApiInterface
{
    public function __construct(
        private WarehouseProductRepository $warehouseProductRepository,
        private DistrivetProductRepository $distrivetProductRepository,
        private AquaSupplierRepository     $aquaSupplierRepository,
    )
    {
    }

    public function getDefaultFulfillmentCostsIndexByProduct(): array
    {
        return $this->warehouseProductRepository->findAllDefaultProductFulfillmentCost();
    }

    /**
     * @throws KpyProductNotFoundException
     */
    public function findDistrivetProductById(string $distrivetId): DistrivetProduct
    {
        return $this->distrivetProductRepository->findByDistrivetId($distrivetId);
    }

    /**
     * @throws KpyEntityNotFoundException
     */
    public function findSupplierBy(string $code): AquaOperationCustomer
    {
        return $this->aquaSupplierRepository->findByNifOrFail($code);
    }
}
