<?php

namespace App\Shared\Domain;

class AquaOperationCustomer
{
    private string $code;

    private string $name;

    private string $formaPago;

    private string $nEfecto;

    private string $nCuenta;

    private array $descuentos = [];

    private float $descuentoEnCascadaAcumulado = 1.0;

    private bool $exentoIVA = false;

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;
        return $this;
    }

    public function getFormaPago(): string
    {
        return $this->formaPago;
    }

    public function setFormaPago(string $formaPago): static
    {
        $this->formaPago = $formaPago;
        return $this;
    }

    public function getNEfecto(): string
    {
        return $this->nEfecto;
    }

    public function setNEfecto(string $nEfecto): static
    {
        $this->nEfecto = $nEfecto;
        return $this;
    }

    public function getNCuenta(): string
    {
        return $this->nCuenta;
    }

    public function setNCuenta(string $nCuenta): static
    {
        $this->nCuenta = $nCuenta;
        return $this;
    }

    public function getDescuentos(): array
    {
        return $this->descuentos;
    }

    public function setDescuentos(array $descuentos): static
    {
        $this->descuentos = $descuentos;
        foreach ($descuentos as $descuento) {
            $this->descuentoEnCascadaAcumulado *= 1 - ($descuento / 100);
        }

        return $this;
    }

    public function getDescuentoEnCascadaAcumulado(): float
    {
        return $this->descuentoEnCascadaAcumulado;
    }

    public function isExentoIVA(): bool
    {
        return $this->exentoIVA;
    }

    public function setExentoIVA(bool $exentoIVA): static
    {
        $this->exentoIVA = $exentoIVA;
        return $this;
    }
}
