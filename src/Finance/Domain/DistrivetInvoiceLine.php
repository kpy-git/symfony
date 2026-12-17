<?php

namespace App\Finance\Domain;

use App\Shared\Domain\AquaMovementLine;

final class DistrivetInvoiceLine extends AquaMovementLine
{
    private string $distrivetCode;

    public function getDistrivetCode(): string
    {
        return $this->distrivetCode;
    }

    public function setDistrivetCode(string $distrivetCode): self
    {
        $this->distrivetCode = $distrivetCode;
        return $this;
    }
}
