<?php

namespace App\Warehouse\Domain\PaymentCommissionStrategy;

class RedsysCommission implements PaymentCommissionStrategyInterface
{

    public function calculateCommission(float $totalPaid): float
    {
        if (time() <= \DateTimeImmutable::createFromFormat('d-m-Y', '01-07-2027')->getTimestamp()) {
            return 0;
        }

        return $totalPaid > 0 ? round($totalPaid * 0.003, 2) : 0;
    }
}
