<?php

namespace App\Warehouse\Command;

use App\Shared\Infrastructure\Database\DatabaseInterface;
use App\Shared\Infrastructure\Database\Exception\KpySqlException;

readonly class PrebuyAddProductCommand implements CommandInterface
{

    public function __construct(private DatabaseInterface $aquaDatabase)
    {
    }

    public function getName(): string
    {
        return 'kpy.warehouse.command.prebuy_product_add';
    }

    public function execute(array $params = []): bool
    {
        try {
            $this->aquaDatabase->beginTransaction();

            $result = $this->aquaDatabase->getRow(
                "SELECT UNIDADES, PEDIDOS FROM DATKPYPREBUY03 WITH(NOLOCK) WHERE CODIGO = '{$params['sku']}'"
            );

            $currentQuantity = isset($result['UNIDADES']) ? (int)$result['UNIDADES'] : 0;

            if ($currentQuantity > 0) {
                $stmt = $this->aquaDatabase->prepare("UPDATE DATKPYPREBUY03 SET UNIDADES=?, PEDIDOS=? WHERE CODIGO=?");
                $stmt->bindValue(1, $currentQuantity + $params['quantity'], \PDO::PARAM_INT);
                $stmt->bindValue(2, sprintf("%s,%d", trim($result['PEDIDOS']), $params['id_order']));
                $stmt->bindValue(3, $params['sku']);

            } else {
                $stmt = $this->aquaDatabase->prepare("INSERT INTO DATKPYPREBUY03 (UNIDADES, CODIGO, PEDIDOS) VALUES (?, ?, ?)");

                $stmt->bindValue(1, $params['quantity'], \PDO::PARAM_INT);
                $stmt->bindValue(2, $params['sku']);
                $stmt->bindValue(3, $params['id_order']);
            }


            $stmt->execute();

            $this->aquaDatabase->commit();

            return true;

        } catch (\PDOException $e) {
            $this->aquaDatabase->rollBack();

            throw new KpySqlException(
                $e->getMessage(),
                __METHOD__,
                $this->aquaDatabase->getLastSql(),
                $this->aquaDatabase->getSqlError()
            );
        }
    }
}
