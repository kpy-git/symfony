<?php

namespace App\Warehouse\Domain\ValueObject;

use App\Shared\Domain\ValueObject\ProductCode;
use Symfony\Component\Serializer\Attribute\SerializedName;

readonly class ShoppingListProduct
{
    public function __construct(
        #[SerializedName('sku')]
        private ProductCode        $productCode,
        private int                $quantity = 0,
        private string             $name = '',
        private \DateTimeImmutable $updatedAt = new \DateTimeImmutable(),
    )
    {
    }

    public function getProductCode(): ProductCode
    {
        return $this->productCode;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
