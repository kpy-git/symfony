<?php

namespace App\Finance\Domain;

use App\Shared\Domain\AquaOperationType;
use App\Shared\Domain\ValueObject\Tax;
use App\Warehouse\Infrastructure\API\WarehousePublicApi;

readonly class DistrivetInvoiceFactory
{
    public function __construct(
        private WarehousePublicApi $warehouseApi
    )
    {
    }

    public function fromDistrivetResponse(array $response): DistrivetInvoice
    {
        $invoice = new DistrivetInvoice()
            ->setOrderId($response["YourReference"])
            ->setInvoiceNumber($response["InvoiceNo"])
            ->setOperationDate(\DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s', $response["Date"]))
            ->setCustomer($this->warehouseApi->findSupplierBy('400000001'))
            ->setAlmacen('DISTRIVET')
            ->setOperationType(AquaOperationType::FACTURA_COMPRA)
            ->setDocNumber(preg_replace('/[^0-9-]/', '', $response["InvoiceNo"]));

        foreach ($response['line'] as $product) {
            if ($product['Type'] !== 'Producto') {
                continue;
            }

            $distrivetProduct = $this->warehouseApi->findDistrivetProductById($product['ItemNo']);

            $unitPrice = (float)bcdiv((string)$product['Amount'], (string)$product['Quantity'], 6);

            $line = new DistrivetInvoiceLine()
                ->setName($distrivetProduct->getName())
                ->setProductCode($distrivetProduct->getProductCode())
                ->setWeight($distrivetProduct->getWeight())
                ->setVolume($distrivetProduct->getVolume())
                ->setUnits($product['Quantity'])
                ->setDistrivetCode($product['ItemNo'])
                ->setTax(Tax::fromRate($product['VAT']))
                ->setUnitPrice($unitPrice)
                ->setTariff($unitPrice)
                ->setTotalPrice($product['Amount']);

            $invoice->agregaProducto($line);
        }

        return $invoice;
    }
}
