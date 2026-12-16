<?php

namespace App\Shared\Bus\Query;

use App\Shared\Infrastructure\Database\DatabaseInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('kpy.shared.query')]
readonly class KpyAquaProductSearchQuery implements KpyQueryInterface
{
    public function __construct(
        private DatabaseInterface $aquaDatabase,
    )
    {
    }

    public function getName(): string
    {
        return 'kpy.shared.query.aqua_product_search';
    }

    public function fetch(array $params = []): array
    {
        $filter = $params['query']
                |> mb_strtoupper(...)
                |> (fn($x) => str_replace("'", "", $x))
                |> (fn($x) => preg_replace('/\s+/', ' ', $x));
        $items = explode(' ', $filter);

        $skuFilter = '';
        $nameFilter = '';
        foreach ($items as $item) {
            if ($item === '') {
                continue;
            }
            $skuFilter .= (!$skuFilter ? '' : ' OR ') . "P.CODIGO LIKE '%{$item}%'";
            $nameFilter .= (!$nameFilter ? '' : ' AND ') . "UPPER(CAST(P.DESCRIPTEC AS VARCHAR(255))) LIKE '%{$item}%'";
        }

        $sql = "SELECT RTRIM(P.CODIGO) AS SKU, UPPER(CAST(P.DESCRIPTEC AS VARCHAR(255))) AS NOMBRE, P.PESO,
                    RTRIM(F.NOMBRE) AS FABRICANTE
                FROM DATIN03 P WITH(NOLOCK)
                LEFT JOIN DATPYMFABRICANTES03 F WITH(NOLOCK) ON F.CODIGO = P.FABRICANTE
                WHERE P.CONTROLADO = 1
                    AND (({$skuFilter}) or ({$nameFilter}))
                    AND P.DESCRIPTEC NOT LIKE '%FLYER%'
                    AND P.DESCRIPTEC NOT LIKE '%REGALO%'
                    AND P.DESCRIPTEC NOT LIKE '%MUESTRA%'";

        if (!isset($params['excludeKC']) || (strtolower($params['excludeKC']) === 'true' || (int)$params['excludeKC'] === 1)) {
            $sql .= " AND P.CODIGO NOT LIKE 'KC%' ";
        }

        $results = $this->aquaDatabase->execute($sql);

        if (empty($results)) {
            return [];
        }

        $format_weight = static fn(float $weight): string => $weight < 1 ? ($weight * 1000) . ' gr' : $weight . ' kg';

        return array_map(static function (array $result) use ($format_weight) {
            return [
                'sku' => $result['SKU'],
                'name' => $result['NOMBRE'],
                'manufacturer' => $result['FABRICANTE'],
                'weight' => (float)$result['PESO'],
                'formatWeight' => $format_weight((float)$result['PESO']),
            ];
        }, $results);
    }
}
