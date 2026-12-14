<?php

namespace App\ShippingCostCalculator\Domain;

use App\Shared\Domain\Destination;
use App\ShippingCostCalculator\Domain\Aggregate\Range;
use App\ShippingCostCalculator\Domain\Aggregate\RangeAdditionalPerKg;
use App\ShippingCostCalculator\Domain\Exception\ShippingCostException;

class Carrier
{

    private array $rangesByDestination;

    private array $rangesAdditionalPerKgByDestination;


    public function __construct(
        private readonly int    $id,
        private readonly string $name,
        private readonly string $serviceAqua,
        private readonly float  $maxShippingWeight,
        private readonly float  $additionalCostPerShipment,
        private readonly bool   $multiparcelAllowed = false,
        private readonly float  $maxParcelWeight = .0 )
    {
        $this->rangesByDestination = [];
        $this->rangesAdditionalPerKgByDestination = [];
    }

    public function setRangesByDestination(Destination $destination, array $ranges): void
    {
        foreach ($ranges as $range) {
            if ($range instanceof Range) {
                $this->rangesByDestination[$destination->value][] = $range;
            } else {
                $this->rangesAdditionalPerKgByDestination[$destination->value] = $range;
            }
        }
    }

    public function __toString(): string
    {
        return $this->name;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getServiceId(): string
    {
        return $this->serviceAqua;
    }

    public function getMaxParcelWeight(): float
    {
        return $this->maxParcelWeight;
    }

    public function getMaxShippingWeight(): float
    {
        return $this->maxShippingWeight;
    }

    public function isWeightAllowed(float $weight): bool
    {
        return $weight <= $this->maxShippingWeight;
    }

    public function isMultiparcelAllowed(): bool
    {
        return $this->multiparcelAllowed;
    }

    public function getRangeAdditionalPerKgByDestination(Destination $destination): ?RangeAdditionalPerKg
    {
        if (!isset($this->rangesByDestination[$destination->value])) {
            return null;
        }

        return $this->rangesAdditionalPerKgByDestination[$destination->value] ?? null;
    }

    /**
     * @throws ShippingCostException
     */
    public function getHighestRangeCostByDestination(Destination $destination): float
    {
        if (!isset($this->rangesByDestination[$destination->value])) {
            throw new ShippingCostException(sprintf("El transportista \"%s\" no tiene ningún rango configurado para \"%s\"", $this, $destination->value));
        }

        return array_last($this->rangesByDestination[$destination->value])->getCost();
    }

    /**
     * @throws ShippingCostException
     */
    public function getCostAdditionalPerKg(Destination $destination): float
    {
        if (!isset($this->rangesAdditionalPerKgByDestination[$destination->value])) {
            throw new ShippingCostException(sprintf('El transportista "%s" no tiene tarifa adicional por kilo para "%s"', $this, $destination->value));
        }

        return $this->rangesAdditionalPerKgByDestination[$destination->value]->getCost();
    }

    /**
     * @throws ShippingCostException
     */
    public function getInitWeightAdditionalPerKg(Destination $destination): float
    {
        if (!isset($this->rangesAdditionalPerKgByDestination[$destination->value])) {
            throw new ShippingCostException(sprintf('El transportista "%s" no tiene tarifa adicional por kilo para "%s"', $this, $destination->value));
        }

        return $this->rangesAdditionalPerKgByDestination[$destination->value]->getFromWeight();
    }

    /**
     * @throws ShippingCostException
     */
    public function getRangesByDestination(Destination $destination): array
    {
        if (!isset($this->rangesByDestination[$destination->value])) {
            throw new ShippingCostException(sprintf("El transportista \"%s\" no tiene ningún rango configurado para \"%s\"", $this, $destination->value));
        }

        return $this->rangesByDestination[$destination->value];
    }

    public function hasAdditionalCostPerKgByDestination(Destination $destination): bool
    {
        return isset($this->rangesAdditionalPerKgByDestination[$destination->value]);
    }

    public function getAdditionalCostPerShipment(): float
    {
        return $this->additionalCostPerShipment;
    }
}
