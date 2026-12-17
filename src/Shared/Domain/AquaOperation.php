<?php

namespace App\Shared\Domain;

use App\Shared\Domain\ValueObject\Tax;

class AquaOperation
{
    private string $numeroDocumento;

    private int $lineasPendientes;

    private int $unidades;

    private float $peso;

    private float $volumen;

    /** @var AquaMovementLine[] */
    private array $productos;

    private ?AquaOperationCustomer $customer = null;

    private float $total;

    private float $totalIVA;

    private float $totalTarifa;

    private float $baseIVA1;

    private float $baseIVA2;

    private float $baseIVA3;

    private string $hora;

    private AquaOperationType $tipoOperacion;

    private string $almacen;

    private string $areaDescarga;

    private string $muelle;

    private string $moneda;

    private string $formato;

    private string $usuario;

    private int $precisionOperacion;

    private int $precisionLinea;

    private \DateTimeImmutable $operationDate;

    private \DateTimeImmutable $creationDate;

    public function __construct()
    {
        $this->productos = [];
        $this->numeroDocumento = '';

        $this->total = 0;
        $this->totalIVA = 0;
        $this->totalTarifa = 0;
        $this->baseIVA1 = 0;
        $this->baseIVA2 = 0;
        $this->baseIVA3 = 0;

        $this->lineasPendientes = 0;
        $this->unidades = 0;
        $this->peso = 0.0;
        $this->volumen = 0.0;

        $this->hora = date('H:i:s');
        $this->creationDate = new \DateTimeImmutable();

        $this->almacen = $_ENV['AQUA_DEFAULT_WAREHOUSE'];
        $this->areaDescarga = 'DESC';
        $this->muelle = 'MUEN';
        $this->moneda = 'EUR';
        $this->formato = 'BUY_BUYS';
        $this->precisionOperacion = 2;
        $this->precisionLinea = 6;
        $this->operationDate = new \DateTimeImmutable();

        $this->usuario = 'BOT';
    }

    public function setOperationType(AquaOperationType $operationType): static
    {
        $this->tipoOperacion = $operationType;
        return $this;
    }

    public function getOperationDate(): \DateTimeImmutable
    {
        return $this->operationDate;
    }

    public function setOperationDate(\DateTimeImmutable $operationDate): static
    {
        $this->operationDate = $operationDate;
        return $this;
    }

    public function setCustomer(AquaOperationCustomer $customer): static
    {
        $this->customer = $customer;
        return $this;
    }

    public function getCustomer(): AquaOperationCustomer
    {
        return $this->customer;
    }

    public function agregaProducto(AquaMovementLine $producto): void
    {
        $this->productos[] = $producto;

        $this->totalTarifa = (float)bcadd($this->totalTarifa, bcmul($producto->getTariff(), $producto->getUnits(), $this->precisionLinea), $this->precisionLinea);

        $productFinalPrice = (float)bcmul($producto->getTotalPriceTaxExcl(), $this->customer->getDescuentoEnCascadaAcumulado(), $this->precisionLinea);
        $this->total += $productFinalPrice;

        if (!$this->customer->isExentoIVA()) {
            $this->totalIVA += ($producto->getTax()->getTaxRate() * $productFinalPrice) - $productFinalPrice;
            $this->acumulaBase($producto->getTotalPriceTaxExcl(), $producto->getTax());
        }

        $this->lineasPendientes++;
        $this->unidades += $producto->getUnits();

        $this->peso += $producto->getUnits() * $producto->getWeight();
        $this->volumen += $producto->getVolume() * $producto->getUnits();
    }

    private function acumulaBase(float $base, Tax $tax): void
    {
        if ($tax === Tax::_10) {
            $this->baseIVA3 += $base;
        } else if ($tax === Tax::_21) {
            $this->baseIVA2 += $base;
        } else if ($tax === Tax::_4) {
            $this->baseIVA1 += $base;
        }
    }

    public function getProductos(): array
    {
        return $this->productos;
    }

    public function getNumeroDocumento(): string
    {
        return $this->numeroDocumento;
    }

    public function getLineasPendientes(): int
    {
        return $this->lineasPendientes;
    }

    public function getUnidades(): int
    {
        return $this->unidades;
    }

    public function getPeso(): float
    {
        return $this->peso;
    }

    public function getVolumen(): float
    {
        return $this->volumen;
    }

    public function getMuelle(): string
    {
        return $this->muelle;
    }

    public function getMoneda(): string
    {
        return $this->moneda;
    }

    public function getFormato(): string
    {
        return $this->formato;
    }

    public function getUsuario(): string
    {
        return $this->usuario;
    }

    public function getPrecisionOperacion(): int
    {
        return $this->precisionOperacion;
    }

    public function getPrecisionLinea(): int
    {
        return $this->precisionLinea;
    }

    public function getAreaDescarga(): string
    {
        return $this->areaDescarga;
    }

    public function getAlmacen(): string
    {
        return $this->almacen;
    }

    public function getHora(): string
    {
        return $this->hora;
    }

    public function getTipoOperacion(): AquaOperationType
    {
        return $this->tipoOperacion;
    }

    public function getTotal(): float
    {
        return $this->total;
    }

    public function getTotalIVA(): float
    {
        return round($this->totalIVA, $this->precisionOperacion);
    }

    public function getTotalTarifa(): float
    {
        return $this->totalTarifa;
    }

    public function getBaseIVA1(): float
    {
        return $this->baseIVA1;
    }

    public function getBaseIVA2(): float
    {
        return $this->baseIVA2;
    }

    public function getBaseIVA3(): float
    {
        return $this->baseIVA3;
    }

    public function setDocNumber(string $docNumber): static
    {
        $this->numeroDocumento = $docNumber;
        return $this;
    }

    public function setAlmacen(string $almacen): static
    {
        $this->almacen = $almacen;
        return $this;
    }

    public function setPrecisionOperacion(int $precisionOperacion): static
    {
        $this->precisionOperacion = $precisionOperacion;
        return $this;
    }

    public function setPrecisionLinea(int $precisionLinea): static
    {
        $this->precisionLinea = $precisionLinea;
        return $this;
    }

    public function setUsuario(string $usuario): static
    {
        $this->usuario = $usuario;
        return $this;
    }

    public function setFormato(string $formato): static
    {
        $this->formato = $formato;
        return $this;
    }

    public function setLineasPendientes(int $lineasPendientes): static
    {
        $this->lineasPendientes = $lineasPendientes;
        return $this;
    }

    public function setUnidades(int $unidades): static
    {
        $this->unidades = $unidades;
        return $this;
    }

    public function getOperationDateFormatted(string $format='d/m/Y'): string
    {
        return $this->operationDate->format($format);
    }

    public function getCreationDateFormatted(string $format='d/m/Y'): string
    {
        return $this->creationDate->format($format);
    }

    public function getTotalTaxIncl(): float
    {
        $base = array_reduce(
            [$this->getBaseIVA1(), $this->getBaseIVA2(), $this->getBaseIVA3()],
            fn (string $carry, float $x): string => bcadd((string)$x, $carry, $this->precisionLinea),
            '0'
        );

        return bcadd((string)$this->getTotalIVA(), $base, $this->precisionOperacion);
    }
}
