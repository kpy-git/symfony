<?php

namespace App\Warehouse\Infrastructure\Persistence\Repository;

use App\Shared\Domain\Exception\KpyProductNotFoundException;
use App\Shared\Domain\ValueObject\ProductCode;
use App\Shared\Infrastructure\Database\DatabaseInterface;
use App\Warehouse\Domain\ValueObject\DistrivetProduct;

readonly class DistrivetProductRepository
{
    private \PDOStatement $statementByDistrivetId;

    public function __construct(
        private DatabaseInterface $aquaDatabase,
        private DatabaseInterface $kompyDatabase,
    )
    {
        $this->statementByDistrivetId = $this->kompyDatabase->prepareForSelect(
            "SELECT id_product, id_product_attribute FROM ps_kpy_distrivet_stock WHERE distrivet_id = :distrivetId"
        );
    }

    /**
     * @throws KpyProductNotFoundException
     */
    public function findByDistrivetId(string $distrivetId): DistrivetProduct
    {
        $this->statementByDistrivetId->bindValue('distrivetId', $distrivetId);
        $this->statementByDistrivetId->execute();

        $result = $this->statementByDistrivetId->fetch(\PDO::FETCH_ASSOC);

        if (empty($result)) {
            throw new KpyProductNotFoundException('No product with Distrivet ID ' . $distrivetId . ' found.');
        }

        $productCode = ProductCode::from($result['id_product'], $result['id_product_attribute']);
        $aquaInfo = $this->getAquaInfo($productCode->getSku());

        if (empty($aquaInfo)) {
            throw new KpyProductNotFoundException('No existe ningún producto en AQUA con el código \'' . $productCode->getSku() . '\'');
        }

        return new DistrivetProduct(
            $productCode,
            $distrivetId,
            $aquaInfo['NAME'],
            (float)$aquaInfo['PESO'],
            (float)$aquaInfo['VOLUMEN']
        );
    }

    private function getAquaInfo(string $sku): array
    {
        return $this->aquaDatabase->getRow(
            "SELECT CAST(DESCRIPTEC AS VARCHAR(255)) AS NAME, PESO, VOLUMEN FROM DATIN03 WITH(NOLOCK) WHERE CODIGO='{$sku}'"
        );
    }
}
