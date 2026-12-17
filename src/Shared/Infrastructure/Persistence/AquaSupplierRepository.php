<?php

namespace App\Shared\Infrastructure\Persistence;

use App\Shared\Domain\AquaOperationCustomer;
use App\Shared\Domain\Exception\KpyEntityNotFoundException;
use App\Shared\Infrastructure\Database\DatabaseInterface;

readonly class AquaSupplierRepository
{
    public function __construct(private DatabaseInterface $aquaDatabase)
    {
    }

    /**
     * @throws KpyEntityNotFoundException
     */
    public function findByNifOrFail(string $code): AquaOperationCustomer
    {
        $sql = "SELECT Isnull(FP.CUENTA,'') AS CUENTA,
                    IsNull(FP.TIPOEFECTO,'') AS EFECTO,
                    PROV.DESCUENTO1,
                    PROV.DESCUENTO2,
                    PROV.DESCUENTO3,
                    PROV.DESCUENTO4,
                    PROV.DESCUENTO5,
                    PROV.DESCUENTO6,
                    PROV.ENTFPAGO,
                    PROV.EXENTO_IVA,
                    RTRIM(PROV.COMERCIAL) AS NOMBRE
                FROM DATPROV03 PROV WITH(NOLOCK)
				LEFT JOIN DATFP03 FP WITH (NOLOCK) ON FP.NUMERO = PROV.ENTFPAGO
				WHERE PROV.NIF='{$code}'";

        $results = $this->aquaDatabase->getRow($sql);

        if (empty($results)) {
            throw new KpyEntityNotFoundException(sprintf('No existe ningún proveedor con el código "%s"', $code));
        }

        $supplier = new AquaOperationCustomer()
            ->setCode($code)
            ->setExentoIVA(strtoupper(trim($results['EXENTO_IVA'])) === 'S')
            ->setNCuenta($results['CUENTA'])
            ->setNEfecto($results['EFECTO'])
            ->setFormaPago($results['ENTFPAGO'])
            ->setName($results['NOMBRE']);

        $discounts = [];
        for ($i = 1; $i < 7; $i++) {
            $discounts[] = (float)$results['DESCUENTO' . $i];
        }

        $supplier->setDescuentos($discounts);

        return $supplier;
    }
}
