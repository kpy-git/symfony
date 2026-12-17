<?php

namespace App\Shared\Domain;

enum AquaOperationType: string
{
    case FACTURA_COMPRA = 'F';
    case FACTURA_VENTA = 'T';

    case PEDIDO_VENTA = 'C';
    case PEDIDO_COMPRA = 'P';

    case REGULARIZACION = 'X';
}
