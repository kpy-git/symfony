<?php

namespace App\Shared\Domain;

use App\Shared\Domain\ValueObject\ProductCode;
use App\Shared\Domain\ValueObject\Tax;

class AquaMovementLine
{
    private ProductCode $productCode;

    private string $name;

    private int $units;

    private float $unitPrice;

    private float $totalPrice;

    private float $discount;

    private float $tariff;

    private Tax $tax;

    private float $weight;

    private float $volume;

    public function __construct()
    {
        $this->discount = 0;
        $this->tariff = 0;
        $this->tax = Tax::_10;
        $this->weight = 0;
        $this->volume = 0;
        $this->totalPrice = .0;
        $this->unitPrice = .0;
    }

    public function getProductCode(): ProductCode
    {
        return $this->productCode;
    }

    public function setProductCode(ProductCode $productCode): static
    {
        $this->productCode = $productCode;
        return $this;
    }


    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    public function getUnits(): int
    {
        return $this->units;
    }

    public function setUnits(int $units): static
    {
        $this->units = $units;
        return $this;
    }

    public function getUnitPrice(): float
    {
        return $this->unitPrice;
    }

    public function setUnitPrice(float $unitPrice): static
    {
        $this->unitPrice = $unitPrice;
        return $this;
    }

    public function getTotalPrice(): float
    {
        return $this->totalPrice;
    }

    public function setTotalPrice(float $totalPrice): static
    {
        $this->totalPrice = $totalPrice;
        return $this;
    }

    public function getDiscount(): float
    {
        return $this->discount;
    }

    public function setDiscount(float $discount): static
    {
        $this->discount = $discount;
        return $this;
    }

    public function getTariff(): float
    {
        return $this->tariff;
    }

    public function setTariff(float $tariff): static
    {
        $this->tariff = $tariff;
        return $this;
    }

    public function getTax(): Tax
    {
        return $this->tax;
    }

    public function setTax(Tax $tax): static
    {
        $this->tax = $tax;
        return $this;
    }

    public function getWeight(): float
    {
        return $this->weight;
    }

    public function setWeight(float $weight): static
    {
        $this->weight = $weight;
        return $this;
    }

    public function getVolume(): float
    {
        return $this->volume;
    }

    public function setVolume(float $volume): static
    {
        $this->volume = $volume;
        return $this;
    }

    public function getUnitPriceTaxInc(): float
    {
        return $this->tax->applyTaxToAmount($this->unitPrice);
    }

    public function getTotalPriceTaxExcl(): float
    {
        return (float)bcmul((string)$this->unitPrice, (string)$this->units, 6);
    }

    public function getTotalPriceTaxInc(): float
    {
        return $this->tax->applyTaxToAmount($this->getTotalPriceTaxExcl());
    }
}
