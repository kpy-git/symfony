<?php

namespace App\Shared\Infrastructure\Persistence;

use App\Shared\Domain\AquaMovementLine;
use App\Shared\Domain\AquaOperation;
use App\Shared\Domain\AquaOperationType;
use App\Shared\Domain\Exception\KpyException;
use App\Shared\Domain\Service\AquaCountersHandler;
use App\Shared\Infrastructure\Database\DatabaseInterface;
use App\Shared\Infrastructure\Database\Exception\KpySqlException;

readonly class AquaOperationRepository
{
    private \PDOStatement $stmtExistsOperationByDocNumber;

    public function __construct(
        private DatabaseInterface   $aquaDatabase,
        private AquaCountersHandler $aquaCountersHandler,
    )
    {
        $this->stmtExistsOperationByDocNumber = $this->aquaDatabase->prepare(
            "SELECT CASE
                    WHEN EXISTS(SELECT 1 FROM DATOP03 WITH(NOLOCK) WHERE NUMERO_DOC=:docNumber AND TIPOOPER=:opeType) THEN 1
                    ELSE 0
                END AS EXISTS_ORDER"
        );
    }

    /**
     * @throws KpyException
     */
    public function save(AquaOperation $aquaOperation): void
    {
        if (empty($aquaOperation->getProductos())) {
            throw new KpyException('No se puede crear una operación sin líneas');
        }

        if (!$aquaOperation->getCustomer()) {
            throw new KpyException("No se puede crear una operación sin cliente");
        }

        if ($this->existsOperation($aquaOperation->getNumeroDocumento(), $aquaOperation->getTipoOperacion())) {
            throw new KpyException("Ya existe una operación con el mismo número de documento");
        }

        $operationNumber = $this->aquaCountersHandler->getNewOperationNumber();
        $positions = $this->aquaCountersHandler->getNewRangeOperationNumber(count($aquaOperation->getProductos()));

        if (count($positions) !== count($aquaOperation->getProductos())) {
            throw new KpyException('No se han obtenido el número de posiciones necesarias para crear la operación');
        }

        $descuentosEnCascada = $aquaOperation->getCustomer()->getDescuentos();

        try {
            $this->aquaDatabase->beginTransaction();

            $sqlOperacion = "
                INSERT INTO DATOP03 (
                    NUMERO, PENDIENTES, FECHA, NUMERO_DOC, FORMAP, TIPOOPER, TOTAL, TOTIVA, ARTICULOS,
                    NEFECTO, NIF, NCUENTA, BASEIVA1, BASEIVA2, BASEIVA3, PCIVA1, PCIVA2, PCIVA3,
                    PCREC1, PCREC2, PCREC3, T_TARIFA, HORA, CENTRO, UNIDADES, PESO, VOLUMEN, MONEDA,
                    REVISADO, FORMATO, NUMPRECISI, USUARIO, NUMPREC_LI, TOTALDEC, AREAUNLOAD, WHARF,
                    TOTALIRPF, TOTIVAIRPF, TOTIVAIRPF1, TOTIVAIRPF2, TOTIVAIRPF3, TOTALDECIRPF,
                    EXENTOIVA, FCOSTE, EUROTODIVI, EUROTOMONE, F_PREVISTA,
                    DES1, DES2, DES3, DES4, DES5, DES6
                ) VALUES (
                    :numero, :pendientes, :fecha, :numero_doc, :formap, :tipooper, :total, :totiva, :articulos,
                    :nefecto, :nif, :ncuenta, :baseiva1, :baseiva2, :baseiva3, :pciva1, :pciva2, :pciva3,
                    :pcrec1, :pcrec2, :pcrec3, :t_tarifa, :hora, :centro, :unidades, :peso, :volumen, :moneda,
                    :revisado, :formato, :numprecisi, :usuario, :numprec_li, :totaldec, :areaunload, :wharf,
                    :totalirpf, :totivairpf, :totivairpf1, :totivairpf2, :totivairpf3, :totaldecirpf,
                    :exentoiva, :fcoste, :eurotodivi, :eurotomone, :f_prevista,
                    :des1, :des2, :des3, :des4, :des5, :des6
                )
            ";

            $stmt = $this->aquaDatabase->prepare($sqlOperacion);

            $stmt->bindValue('numero', $operationNumber, \PDO::PARAM_INT);
            $stmt->bindValue('pendientes', $aquaOperation->getLineasPendientes());
            $stmt->bindValue('fecha', $aquaOperation->getOperationDateFormatted());
            $stmt->bindValue('numero_doc', $aquaOperation->getNumeroDocumento());
            $stmt->bindValue('formap', $aquaOperation->getCustomer()->getFormaPago());
            $stmt->bindValue('tipooper', $aquaOperation->getTipoOperacion()->value);
            $stmt->bindValue('total', round($aquaOperation->getTotal(), $aquaOperation->getPrecisionOperacion()));
            $stmt->bindValue('totiva', round($aquaOperation->getTotalIVA(), $aquaOperation->getPrecisionOperacion()));
            $stmt->bindValue('articulos', $aquaOperation->getTotal());
            $stmt->bindValue('nefecto', $aquaOperation->getCustomer()->getNEfecto());
            $stmt->bindValue('nif', $aquaOperation->getCustomer()->getCode());
            $stmt->bindValue('ncuenta', $aquaOperation->getCustomer()->getNCuenta());
            $stmt->bindValue('baseiva1', round($aquaOperation->getBaseIVA1(), $aquaOperation->getPrecisionOperacion()));
            $stmt->bindValue('baseiva2', round($aquaOperation->getBaseIVA2(), $aquaOperation->getPrecisionOperacion()));
            $stmt->bindValue('baseiva3', round($aquaOperation->getBaseIVA3(), $aquaOperation->getPrecisionOperacion()));
            $stmt->bindValue('pciva1', 4);
            $stmt->bindValue('pciva2', 21);
            $stmt->bindValue('pciva3', 10);
            $stmt->bindValue('pcrec1', 0.5);
            $stmt->bindValue('pcrec2', 5.2);
            $stmt->bindValue('pcrec3', 1.4);
            $stmt->bindValue('t_tarifa', round($aquaOperation->getTotalTarifa(), $aquaOperation->getPrecisionOperacion()));
            $stmt->bindValue('hora', $aquaOperation->getHora());
            $stmt->bindValue('centro', $aquaOperation->getAlmacen());
            $stmt->bindValue('unidades', $aquaOperation->getUnidades());
            $stmt->bindValue('peso', $aquaOperation->getPeso());
            $stmt->bindValue('volumen', $aquaOperation->getVolumen());
            $stmt->bindValue('moneda', $aquaOperation->getMoneda());
            $stmt->bindValue('revisado', $aquaOperation->getUsuario());
            $stmt->bindValue('formato', $aquaOperation->getFormato());
            $stmt->bindValue('numprecisi', $aquaOperation->getPrecisionOperacion());
            $stmt->bindValue('usuario', $aquaOperation->getUsuario());
            $stmt->bindValue('numprec_li', $aquaOperation->getPrecisionLinea());
            $stmt->bindValue('totaldec', round($aquaOperation->getTotal(), $aquaOperation->getPrecisionOperacion()));
            $stmt->bindValue('areaunload', $aquaOperation->getAreaDescarga());
            $stmt->bindValue('wharf', $aquaOperation->getMuelle());
            $stmt->bindValue('totalirpf', round($aquaOperation->getTotal(), $aquaOperation->getPrecisionOperacion()));
            $stmt->bindValue('totivairpf', round($aquaOperation->getTotalIVA(), $aquaOperation->getPrecisionOperacion()));
            $stmt->bindValue('totivairpf1', round($aquaOperation->getBaseIVA1(), $aquaOperation->getPrecisionOperacion()));
            $stmt->bindValue('totivairpf2', round($aquaOperation->getBaseIVA2(), $aquaOperation->getPrecisionOperacion()));
            $stmt->bindValue('totivairpf3', round($aquaOperation->getBaseIVA3(), $aquaOperation->getPrecisionOperacion()));
            $stmt->bindValue('totaldecirpf', round($aquaOperation->getTotal(), $aquaOperation->getPrecisionOperacion()));
            $stmt->bindValue('exentoiva', $aquaOperation->getCustomer()->isExentoIVA() ? 1 : 0);
            $stmt->bindValue('fcoste', 1, \PDO::PARAM_INT);
            $stmt->bindValue('eurotodivi', 1, \PDO::PARAM_INT);
            $stmt->bindValue('eurotomone', 1, \PDO::PARAM_INT);
            $stmt->bindValue('f_prevista', $aquaOperation->getCreationDateFormatted());

            for ($i = 0; $i < 6; $i++) {
                $stmt->bindValue('des' . $i + 1, $descuentosEnCascada[$i]);
            }

            $stmt->execute();

            $sqlMovimiento = "
                INSERT INTO DATMO03 (
                    FECHA,
                    NUMERO,
                    POSICION,
                    CODART,
                    UNIDADES,
                    IMPORTE,
                    TOTIMPORTE,
                    TOTAL,
                    IVA,
                    DENOMINACI,
                    TARIFA,
                    DESCUENTO
                ) VALUES (
                    :fecha,
                    :numero,
                    :posicion,
                    :codart,
                    :unidades,
                    :importe,
                    :totimporte,
                    :total,
                    :iva,
                    :denominaci,
                    :tarifa,
                    :descuento
                )
            ";

            $stmtMovement = $this->aquaDatabase->prepare($sqlMovimiento);

            /** @var AquaMovementLine $producto */
            foreach ($aquaOperation->getProductos() as $producto) {
                $posicion = array_shift($positions);

                $stmtMovement->bindValue(':fecha', $aquaOperation->getOperationDateFormatted());
                $stmtMovement->bindValue(':numero', $operationNumber, \PDO::PARAM_INT);
                $stmtMovement->bindValue(':posicion', $posicion, \PDO::PARAM_INT);
                $stmtMovement->bindValue(':codart', $producto->getProductCode()->getSku());
                $stmtMovement->bindValue(':unidades', $producto->getUnits(), \PDO::PARAM_INT);
                $stmtMovement->bindValue(':importe', round($producto->getUnitPrice(), $aquaOperation->getPrecisionLinea()));
                $stmtMovement->bindValue(':totimporte', round($producto->getTotalPriceTaxExcl(), $aquaOperation->getPrecisionLinea()));
                $stmtMovement->bindValue(':total', round($producto->getTotalPriceTaxExcl(), $aquaOperation->getPrecisionLinea()));
                $stmtMovement->bindValue(':iva', $producto->getTax()->getAquaType());
                $stmtMovement->bindValue(':denominaci', mb_substr($producto->getName(), 0, 100));
                $stmtMovement->bindValue(':tarifa', round($producto->getTariff(), $aquaOperation->getPrecisionLinea()));
                $stmtMovement->bindValue(':descuento', $producto->getDiscount());

                $stmtMovement->execute();
            }

            $this->aquaDatabase->commit();

        } catch (\PDOException $exception) {
            $this->aquaDatabase->rollBack();

            throw new KpySqlException(
                $exception->getMessage(),
                __METHOD__,
                $this->aquaDatabase->getLastSql(),
                $this->aquaDatabase->getSqlError()
            );
        }
    }

    public function existsOperation(string $docNumber, AquaOperationType $operationType): bool
    {
        $this->stmtExistsOperationByDocNumber->bindValue(':docNumber', $docNumber);
        $this->stmtExistsOperationByDocNumber->bindValue(':opeType', $operationType->value);

        $this->stmtExistsOperationByDocNumber->execute();

        return (bool) $this->stmtExistsOperationByDocNumber->fetchColumn();
    }
}
