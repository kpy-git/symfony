<?php

namespace App\Finance\Domain;

use App\Shared\Domain\AquaOperation;

final class DistrivetInvoice extends AquaOperation
{
    private int $orderId;

    private string $invoiceNumber;

    public function __construct() {
        parent::__construct();
    }

    public function setInvoiceNumber(string $invoiceNumber): DistrivetInvoice
    {
        $this->invoiceNumber = $invoiceNumber;
        return $this;
    }

    public function setOrderId(int $orderId): DistrivetInvoice
    {
        $this->orderId = $orderId;
        return $this;
    }

    public function getInvoiceNumber(): string
    {
        return $this->invoiceNumber;
    }

    public function getOrderId(): int
    {
        return $this->orderId;
    }
}
