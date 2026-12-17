<?php

namespace App\Finance\Infrastructure\Persistence\Doctrine\Model;

use App\Finance\Infrastructure\Persistence\Doctrine\Repository\DistrivetOrderInvoiceRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DistrivetOrderInvoiceRepository::class)]
#[ORM\Table(name: 'finance_distrivet_order_invoice')]
class DistrivetOrderInvoice
{
    #[ORM\Id]
    #[ORM\Column(name: 'id_order')]
    private ?int $orderId = null;

    #[ORM\Column(name:'distrivet_invoice', length: 20, unique: true)]
    private ?string $invoiceNumber = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $invoiceDate = null;

    #[ORM\Column]
    private bool $registered = false;

    public function getOrderId(): ?int
    {
        return $this->orderId;
    }

    public function setOrderId(int $orderId): static
    {
        $this->orderId = $orderId;

        return $this;
    }

    public function getInvoiceNumber(): ?string
    {
        return $this->invoiceNumber;
    }

    public function setInvoiceNumber(string $invoiceNumber): static
    {
        $this->invoiceNumber = $invoiceNumber;

        return $this;
    }

    public function getInvoiceDate(): ?\DateTimeImmutable
    {
        return $this->invoiceDate;
    }

    public function setInvoiceDate(\DateTimeImmutable $invoiceDate): static
    {
        $this->invoiceDate = $invoiceDate;

        return $this;
    }

    public function isRegistered(): ?bool
    {
        return $this->registered;
    }

    public function setRegistered(bool $registered): static
    {
        $this->registered = $registered;

        return $this;
    }
}
