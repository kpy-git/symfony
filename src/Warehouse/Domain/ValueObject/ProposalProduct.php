<?php

namespace App\Warehouse\Domain\ValueObject;

use App\Shared\Domain\ValueObject\ProductCode;
use App\Shared\Domain\ValueObject\Tax;
use Symfony\Component\Serializer\Attribute\SerializedName;

class ProposalProduct
{
    #[SerializedName('sku')]
    private ProductCode $productCode;

    private string $ean = '';

    private string $reference = '';

    private string $name;

    private int $units;

    #[SerializedName('unitPrice')]
    private float $unitPriceTaxExcl;

    private int $stockAvailable = 0;

    #[SerializedName('iva')]
    private ?Tax $tax;

    private int $minimalQuantity = 0;

    private ?string $url;

    private float $weight;

    private float $volume;

    private float $discount;

    private float $tariff;

    private array $orders = [];

    private bool $manual = false;

    public function getProductCode(): ProductCode
    {
        return $this->productCode;
    }

    public function setProductCode(ProductCode $productCode): static
    {
        $this->productCode = $productCode;
        return $this;
    }


    public function setEan(string $ean): static
    {
        $this->ean = trim($ean);
        return $this;
    }

    public function setReference(string $reference): static
    {
        $this->reference = trim($reference);
        return $this;
    }

    public function setName(string $name): static
    {
        $this->name = mb_strtoupper(trim($name));
        return $this;
    }

    public function setUnits(int $units): static
    {
        $this->units = $units;
        return $this;
    }

    // al deserializar automáticamente una petición un número sin decimales viene como entero
    public function setUnitPriceTaxExcl(int|float $unitPriceTaxExcl): static
    {
        $this->unitPriceTaxExcl = (float)$unitPriceTaxExcl;
        return $this;
    }

    public function setStockAvailable(int $stockAvailable): static
    {
        $this->stockAvailable = $stockAvailable;
        return $this;
    }

    public function setTax(Tax $tax): static
    {
        $this->tax = $tax;
        return $this;
    }

    public function getEan(): string
    {
        return $this->ean;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getUnits(): int
    {
        return $this->units;
    }

    public function getUnitPriceTaxExcl(): float
    {
        return $this->unitPriceTaxExcl;
    }

    public function getStockAvailable(): int
    {
        return $this->stockAvailable;
    }

    public function getTax(): Tax
    {
        return $this->tax;
    }

    public function getMinimalQuantity(): int
    {
        return $this->minimalQuantity;
    }

    public function setMinimalQuantity(int $minimalQuantity): static
    {
        $this->minimalQuantity = max(1, $minimalQuantity);
        return $this;
    }

    public function getUnitPriceTaxInc(): float
    {
        return $this->tax->applyTaxToAmount($this->unitPriceTaxExcl);
    }

    public function getTotalPriceTaxExcl(): float
    {
        return (float)bcmul((string)$this->unitPriceTaxExcl, (string)$this->units, 6);
    }

    public function getTotalPriceTaxInc(): float
    {
        return $this->tax->applyTaxToAmount($this->getTotalPriceTaxExcl());
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(?string $url): static
    {
        $this->url = $url;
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

    public function setTariff(int|float $tariff): static
    {
        $this->tariff = (float)$tariff;
        return $this;
    }

    public function setOrders(string $orders): static
    {
        $this->orders = explode(',', trim($orders));
        return $this;
    }

    public function getOrdersAsString(): string
    {
        if (empty($this->orders)) {
            return '';
        }

        return count($this->orders) > 1 ? implode(' ,', $this->orders) : (string)$this->orders[0];
    }

    public function getOrders(): array
    {
        return $this->orders;
    }

    public function isManual(): bool
    {
        return $this->manual;
    }

    public function setManual(bool $manual): static
    {
        $this->manual = $manual;
        return $this;
    }
}
