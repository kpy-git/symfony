<?php

namespace App\Warehouse\Infrastructure\Persistence\Repository;

use App\Shared\Domain\ValueObject\ProductCode;
use App\Shared\Infrastructure\Database\DatabaseInterface;
use App\Shared\Infrastructure\Database\Exception\KpySqlException;
use App\Warehouse\Domain\ValueObject\ShoppingListProduct;

readonly class AquaShoppingListProductRepository
{
    public function __construct(private DatabaseInterface $aquaDatabase)
    {
    }

    public function findAll(): array
    {
        $sql = "SELECT
                RTRIM(SP.CODIGO) AS SKU,
                SP.UNIDADES,
                CAST(P.DESCRIPTEC AS VARCHAR(255)) AS NOMBRE,
                SP.FECHA
            FROM DATKPYSHOPPINGLIST03 SP WITH(NOLOCK)
            INNER JOIN DATIN03 P WITH(NOLOCK) ON P.CODIGO = SP.CODIGO
            ORDER BY SP.FECHA";

        return array_map(static function (array $row): ShoppingListProduct {
            return new ShoppingListProduct(
                ProductCode::fromSKU($row['SKU']),
                (int)$row['UNIDADES'],
                $row['NOMBRE'],
                \DateTimeImmutable::createFromFormat('Y-m-d H:i:s.v', $row['FECHA']),
            );
        }, $this->aquaDatabase->execute($sql));
    }

    /**
     * @throws KpySqlException
     */
    public function add(ShoppingListProduct $product): void
    {
        try {
            $this->aquaDatabase->beginTransaction();

            $this->remove($product);

            $stmt = $this->aquaDatabase->prepare("INSERT INTO DATKPYSHOPPINGLIST03 (UNIDADES, FECHA, CODIGO) VALUES (?, ?, ?)");

            $stmt->bindValue(1, $product->getQuantity(), \PDO::PARAM_INT);
            $stmt->bindValue(2, date('d/m/Y H:i:s'));
            $stmt->bindValue(3, $product->getProductCode()->getSku());

            $stmt->execute();

            $this->aquaDatabase->commit();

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

    public function remove(ShoppingListProduct $product): void
    {
        $this->aquaDatabase->execute("DELETE FROM DATKPYSHOPPINGLIST03 WHERE CODIGO='{$product->getProductCode()->getSku()}'");
    }
}
