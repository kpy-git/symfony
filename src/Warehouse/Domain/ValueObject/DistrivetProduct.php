<?php

namespace App\Warehouse\Domain\ValueObject;

use App\Shared\Domain\ValueObject\ProductCode;

readonly class DistrivetProduct
{
    public function __construct(
        private ProductCode $productCode,
        private string $distrivetId,
        private string $name = '',
        private float $weight = .0,
        private float $volume = .0,
    )
    {
    }

    public function getProductCode(): ProductCode
    {
        return $this->productCode;
    }

    public function getDistrivetId(): string
    {
        return $this->distrivetId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getWeight(): float
    {
        return $this->weight;
    }

    public function getVolume(): float
    {
        return $this->volume;
    }
}
