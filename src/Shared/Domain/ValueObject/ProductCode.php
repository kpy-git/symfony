<?php

namespace App\Shared\Domain\ValueObject;

use App\Shared\Domain\Exception\KpyInvalidProductCode;

class ProductCode
{
    private string $sku;

    private function __construct(private readonly int|string $productId, private readonly ?int $productAttributeId = null)
    {
        $this->sku = $productId . ($productAttributeId !== null ? '-' . $productAttributeId : '');
    }

    /**
     * @throws KpyInvalidProductCode
     */
    public static function fromSKU(string $sku): static
    {
        if (str_contains($sku, '-')) {
            [$id, $attr] = explode('-', $sku);
            return new self((int)$id, (int)$attr);
        }

        if (str_starts_with(strtoupper($sku), 'KC')) {
            return new self(strtoupper($sku));
        }

        throw new KpyInvalidProductCode('Código de producto incorrecto: ' . $sku);
    }

    public static function from(int $productId, int $productAttributeId): static
    {
        return new self($productId, $productAttributeId);
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function getProductId(): int|string
    {
        return $this->productId;
    }

    public function getProductAttributeId(): int
    {
        return $this->productAttributeId;
    }

    public function isCombinationProduct(): bool
    {
        return $this->productAttributeId !== null && $this->productAttributeId !== 0;
    }

    public function getCodeForUrl(): string
    {
        return $this->isCombinationProduct() ? $this->sku : (string)$this->productId;
    }

    public function equals(self $productCode): bool
    {
        return $this->sku === $productCode->getSku();
    }

    public function __toString(): string
    {
        return $this->getSku();
    }

    public function isPrestashopCode(): bool
    {
        return !str_starts_with($this->sku, 'KC');
    }
}
