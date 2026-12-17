<?php

namespace App\Warehouse\Domain;

use App\Shared\Domain\AquaOperationCustomer;

class Supplier extends AquaOperationCustomer
{
    private float $minPurchaseAmount;

    private ?string $cutoffTime;

    private int $fulfillmentDays = 1;

    public function getMinPurchaseAmount(): float
    {
        return $this->minPurchaseAmount;
    }

    public function setMinPurchaseAmount(float $minPurchaseAmount): Supplier
    {
        $this->minPurchaseAmount = $minPurchaseAmount;
        return $this;
    }

    public function getCutoffTime(): ?string
    {
        return $this->cutoffTime;
    }

    public function setCutoffTime(?string $cutoffTime): Supplier
    {
        $this->cutoffTime = $cutoffTime;
        return $this;
    }

    public function getFulfillmentDays(): int
    {
        return $this->fulfillmentDays;
    }

    public function setFulfillmentDays(int $fulfillmentDays): Supplier
    {
        $this->fulfillmentDays = $fulfillmentDays;
        return $this;
    }

}
