<?php

namespace App\Google\Service;

use App\Google\Domain\Command\CommandBus;
use App\Google\Domain\Exception\KpyGoogleException;
use App\Google\Domain\GoogleDebugMode;
use App\Google\Domain\GoogleMerchantFeed;
use App\Google\Infrastructure\Provider\Provider;
use App\Priceshape\Infrastructure\API\PriceshapePublicApiInterface;
use App\Shared\Bus\Command\KpyCommandNotFoundException;
use App\Shared\Domain\Destination;
use App\Shared\Domain\Service\SFTPFileUploader;
use App\Shared\Domain\Service\UrlGenerator;
use App\Shared\Domain\Shop;
use App\Shared\Domain\ValueObject\ProductCode;
use App\Shared\Infrastructure\API\KpyPublicApiInterface;
use App\ShippingCostCalculator\Domain\Builder\CarrierBuilder;
use App\ShippingCostCalculator\Domain\Service\CalculatorShippingCost;
use App\Warehouse\Domain\ValueObject\WarehouseProductFulfillmentCost;
use App\Warehouse\Infrastructure\API\WarehousePublicApiInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

class GoogleMerchantFeedHandler
{
    private array $infoAqua;

    private array $priceShapeInfo;

    private array $idPacks;

    private array $antiparasitarios;

    private array $productosEnRoturaSinStock;

    private array $productosConPrecioEspecial;

    private array $productosConRegalos;

    private array $imagenes;

    private array $combinacionesMayoresFormatosPienso;

    private Shop $shop;

    private string $filename;

    private int $totalCountProducts;

    public function __construct(
        private readonly CalculatorShippingCost       $calculatorShippingCost,
        private readonly Provider                     $provider,
        private readonly CarrierBuilder               $carrierBuilder,
        private readonly CommandBus                   $commandBus,
        private readonly UrlGenerator                 $urlGenerator,
        #[Autowire('%kpy.google.feed_dir%')]
        private readonly string                       $googleFeedDir,
        private readonly PriceshapePublicApiInterface $priceshapePublicApi,
        private readonly WarehousePublicApiInterface  $warehouseApi,
        private readonly KpyPublicApiInterface        $sharedApi,
        private readonly Filesystem                   $filesystem,
        #[Autowire('%env(GOOGLE_SFTP_HOST)%')]
        private readonly string                       $host,
        #[Autowire('%env(GOOGLE_SFTP_USER)%')]
        private readonly string                       $user,
        #[Autowire('%env(GOOGLE_SFTP_PASSWORD)%')]
        private readonly string                       $password,
        #[Autowire('%env(int:GOOGLE_SFTP_PORT)%')]
        private readonly int $port
    )
    {

        $this->filename = 'kompymascotasfeed.xml';

        $this->totalCountProducts = 0;
    }

    /**
     * @throws KpyGoogleException
     */
    public function syncFeed(Shop $shop): void
    {
        $this->shop = $shop;

        $feed = $this->generateFeed($shop);

        $this->saveFeed($feed);

        $this->uploadFeed();
    }

    /**
     * @throws KpyGoogleException
     */
    private function saveFeed(string $feed): void
    {
        if (GoogleDebugMode::on()) {
            $this->filename = 'debug_' . $this->filename;
        }

        $fullPath = $this->googleFeedDir . '/' . $this->filename;

        if (file_exists($fullPath) && !is_writable($fullPath)) {
            throw new KpyGoogleException('No se puede escribir el fichero ' . $fullPath);
        }

        $this->filesystem->dumpFile($fullPath, $feed);
    }

    private function uploadFeed(): void
    {
        if (GoogleDebugMode::off()) {
            new SFTPFileUploader()->uploadFileBySftpWithPassword(
                $this->host,
                $this->user,
                $this->password,
                $this->filename,
                $this->googleFeedDir . '/' . $this->filename,
                $this->port
            );
        }
    }

    public function generateFeed(Shop $shop): string
    {
        $this->shop = $shop;
        $this->calculatorShippingCost->setFixedCarrierAnDestination(
            $this->carrierBuilder->getMRW(),
            Destination::PENINSULA
        );

        $this->infoAqua = $this->provider->infoAqua();

        $productsPrices = [];
        $productsFulfillmentPrices = $this->warehouseApi->getDefaultFulfillmentCostsIndexByProduct();

        /** @var WarehouseProductFulfillmentCost $productFulfillmentPrice */
        foreach ($productsFulfillmentPrices as $productFulfillmentPrice) {
            $productsPrices[$productFulfillmentPrice->getProductCode()->getSku()]['fulfillment_price'] = $productFulfillmentPrice->getFulfillmentCost();
        }

        $productSalesPrices = $this->sharedApi->getProductSalesPricesByShop($shop);

        foreach ($productSalesPrices as $sku => $productSalesPrice) {
            $productsPrices[$sku]['sales_price'] = $productSalesPrice;
        }

        $marcasProhibidas = $this->provider->marcasProhibidas($shop->getId());
        $productosProhibidos = $this->provider->productosProhibidos($shop->getId());
        // ya no se usa
        //$productosManuales   = $this->provider->productosManuales($shop);
        $combinacionesDesactivadas = $this->provider->combinacionesDesactivadas();
        $this->imagenes = $this->provider->cargaImagenes();
        $packs = $this->provider->getPacks();
        $this->idPacks = $this->provider->getArrayIdsPacks();
        $this->antiparasitarios = $this->provider->getProductosAntiparasitarios();
        $this->productosConPrecioEspecial = $this->provider->getProductosConPrecioEspecial($shop->getId());
        $this->productosConRegalos = $this->provider->getProductosConRegalo($this->shop->getId(), $this->shop->getLanguageId());
        $this->combinacionesMayoresFormatosPienso = $this->provider->combinacionesMayoresFormatosPienso();
        $feedAlternativeNamesProduct = $this->provider->getNamesFeed();
        $imagenesPersonalizadas = $this->provider->getImagenesPersonalizadas($shop->getId());
        $this->productosEnRoturaSinStock = $this->provider->getProductosEnRoturaSinStock();

        //$multipacks = $this->provider->getMultipacks($shop->getId());
        $multipacks = [];

        // todo - obtenerlos desde la entidad del bounded context que corresponda
        //$cuponesQueSoloAparecenDesdeGS = $this->provider->getCuponesQueSoloAparecenDesdeGS($shop->getId());
        $cuponesQueSoloAparecenDesdeGS = [];
        //$cuponesAplicadosDirectamenteEnGS = $this->provider->getCuponesAplicadosDirectamenteEnGS($shop->getId());
        $cuponesAplicadosDirectamenteEnGS = [];

        $measuringUnits = $this->provider->getMeasuringUnits();
        $this->priceShapeInfo = $this->priceshapePublicApi->getProductsInfoByCountry($shop->getDefaultCountry()->getISO());
        $brandsWithStockSync = $this->provider->getBrandsWithStockSync();

        // TODO - debe devolver un array de instancias de la clase Producto (Google)
        $productos = $this->provider->getProductosDesdePS($shop);

        $googleFeed = new GoogleMerchantFeed(
            $shop,
            $this->provider->ProductsWithAlternativeSku(),
        );

        $this->totalCountProducts = 0;

        if (GoogleDebugMode::off()) {
            $this->resetProductsInFeed();
        }

        foreach ($productos as $producto) {
            $sku = $producto['sku'];

            if (!array_key_exists($sku, $this->infoAqua)
                || in_array($sku, $productosProhibidos)
                || in_array($producto['attr'], $combinacionesDesactivadas)
            ) {
                continue;
            }

            // si un producto está en liquidación irá en el feed aunque la marca esté prohibida
            if (in_array($producto['id_manufacturer'], $marcasProhibidas) && $this->infoAqua[$sku]['liquidacion'] == 0) {
                continue;
            }

            // al cambiar la consulta que saca los datos de aqua para que saque todos los precios (hasta de los packs)
            // con la el sku existe en el array, los pack irian duplicados, por aquí y luego en el if que controla si tiene pack
            // los packs vienen sin nombre en el array, la informacion del pack se mete en el feed al buscar pack del producto base
            // y NO SEA UN MULTIPACK, estos sí hay que meterlos
            if ($this->infoAqua[$sku]['nombre'] == '' && !array_key_exists($sku, $multipacks)) {
                continue;
            }

            $producto['price'] = $productsPrices[$sku]['sales_price'] ?? 0;

            if ($producto['price'] == 0 || $producto['pvp'] == 0) {
                continue;
            }

            if ($producto['pvp'] < $producto['price']) {
                $producto['pvp'] = $producto['price'];
            }

            $isMultipack = array_key_exists($sku, $multipacks);
            if (!$isMultipack) {
                $producto['peso'] = round($this->infoAqua[$sku]['peso'], 2);
                $producto['ean'] = str_pad(trim($this->infoAqua[$sku]['ean'] ?? ''), 12, "0", STR_PAD_LEFT);
                $producto['referencia'] = trim($this->infoAqua[$sku]['referencia'] ?? '');
            } else {
                // el ean y la ref son las del producto principal del multipack
                $skuPrincipal = $multipacks[$sku]['principal'];
                $producto['ean'] = str_pad(trim($this->infoAqua[$skuPrincipal]['ean']), 12, "0", STR_PAD_LEFT);
                $producto['referencia'] = trim($this->infoAqua[$skuPrincipal]['referencia']);

                $pesoMultipack = 0;
                foreach ($multipacks[$sku]['items'] as $item) {
                    $pesoMultipack += round($this->infoAqua[$item]['peso'], 2);
                }
                $producto['peso'] = $pesoMultipack;
                $producto['multipack'] = count($multipacks[$sku]['items']); // para luego controlar si es multipack al añadir el nodo al xml
            }

            /*if ($this->infoAqua[$sku]['sync'] == 1 && $this->infoAqua[$sku]['stock'] < 2) {
                $producto['availabity'] = "out of stock";
            } else {
                $producto['availabity'] = "in stock";
            }*/
            // la disponibilidad va ahora en la custom_label3
            $availability = $producto['stock'] > 0 || in_array($producto['id_manufacturer'], [3, 77, 78, 75, 93, 173, 121, 203, 4, 199,]) ? 'in stock' : 'out of stock';

            $producto['availabity'] = $availability;

            $producto['url'] = $this->urlGenerator->getProductLink(
                ProductCode::fromSKU($sku),
                $shop,
                $producto['category_rewrite'],
                $producto['product_rewrite']
            );
            //$producto['url'] = Context::getContext()->link->getProductLink($producto['id_product'], null, null, null, $lang, $shop, $producto['attr']);
            if (in_array($sku, $cuponesQueSoloAparecenDesdeGS)) {
                $producto['url'] .= '?' . md5('utm_gs') . '=1';
            }

            if (array_key_exists($sku, $cuponesAplicadosDirectamenteEnGS)) {
                if (strpos('?', $producto['url']) === false) {
                    $producto['url'] .= '?';
                }

                $producto['url'] .= md5('utm_gs_dto') . '=' .
                    ($cuponesAplicadosDirectamenteEnGS[$sku]['tipo'] === 'porcentaje' ? $cuponesAplicadosDirectamenteEnGS[$sku]['valor'] : '0');
            }

            $producto['gastosEnvio'] = $producto['free_shipping'] === 'yes' ? 0 : $googleFeed->getGastosEnvio($producto['price']);

            $producto['description'] = str_replace("&", "&amp;", (trim($producto['description']) == '' ?
                ucwords(strtolower(trim($this->infoAqua[$sku]['nombre']))) : trim($producto['description'])));
            $producto['description'] = str_replace("&", "&amp;", strip_tags($producto['description']));

            $categoria = $this->getCategoria($sku, $producto['mascota']);
            $producto['product_type'] = $categoria;

            if (stripos(trim($this->infoAqua[$sku]['grupoLogistico']), 'HUMEDO') !== false) {
                $nombreProducto = round((float)$this->infoAqua[$sku]['peso'] * 1000, 2) . "Gr " . $producto['name'];
                $producto['unit_pricing_measure'] = round((float)$this->infoAqua[$sku]['peso'] * 1000, 2) . " g";
                $producto['unit_pricing_base_measure'] = "100 g";

            } else if (stripos($categoria, 'alimentaci') !== false) {
                $nombreProducto = round((float)$this->infoAqua[$sku]['peso'], 2) . "Kg " . $producto['name'];
                $producto['unit_pricing_measure'] = round((float)$this->infoAqua[$sku]['peso'], 2) . " kg";
                $producto['unit_pricing_base_measure'] = "1 kg";

            } else {
                $nombreProducto = str_replace("Formato:", "", ucwords(strtolower(trim($this->infoAqua[$sku]['nombre']))));
                if (isset($measuringUnits[$sku])) {
                    $producto['unit_pricing_measure'] = $measuringUnits[$sku]['unit_pricing_measure'];
                    $producto['unit_pricing_base_measure'] = $measuringUnits[$sku]['unit_pricing_base_measure'];
                }
            }

            if (!$isMultipack) {
                $producto['name'] = $nombreProducto . $this->getEtiquetasParaNombreProducto($sku);
            }

            if (isset($feedAlternativeNamesProduct[$sku])) {
                $producto['name'] = $feedAlternativeNamesProduct[$sku];

            }

            if (array_key_exists($sku, $imagenesPersonalizadas)) {
                $producto['image'] = $imagenesPersonalizadas[$sku];
            } else {
                $producto['image'] = $this->getFirstImageUrl(
                    (int)$producto['id_product'],
                    $producto['product_rewrite'],
                    $shop);
            }

            $producto['additional_images'] = [];

            if (count($this->imagenes[$producto['id_product']]) > 1) {
                $producto['additional_images'] = array_map(function (int $imageId) use ($producto, $shop) {
                    return $this->urlGenerator->getImageLink($imageId, $shop, $producto['product_rewrite']);
                }, array_slice($this->imagenes[$producto['id_product']], 1, 10));
            }

            //$producto['custom_label_0'] = $this->getCustomLabel0($sku);
            $producto['custom_label_1'] = in_array($producto['id_manufacturer'], [200, 178, 77, 78, 75, 173]) || $producto['OUTLET'] === 'si' || $isMultipack
                ? 'COMPETITIVO'
                : $this->getCustomLabel1($sku);
            $producto['custom_label_2'] = $this->getCustomLabel2($sku);
            $producto['custom_label_3'] = $availability;

            $precio = $producto['price'];
            if (array_key_exists($sku, $this->productosConPrecioEspecial)) {
                // los productos con precio especial se le calcula el margen con el descuento original no con el de special price
                $precio = $producto['pvp'] * (1 - ($this->productosConPrecioEspecial[$sku]['old_discount'] / 100));
            }

            if (array_key_exists($sku, $cuponesAplicadosDirectamenteEnGS)) {
                if ($cuponesAplicadosDirectamenteEnGS[$sku]['tipo'] === 'porcentaje') {
                    $producto['price'] = round($producto['price'] * (1 - ($cuponesAplicadosDirectamenteEnGS[$sku]['valor'] / 100)), 2);
                } else {
                    $producto['price'] = round($producto['price'] - $cuponesAplicadosDirectamenteEnGS[$sku]['valor'], 2);
                }
            }

            // si el iva de compra viene al 0 al 99.9% será un pack, los packs solo son de pienso
            $ivaDeCompra = $this->infoAqua[$sku]['ivaParaCompras'] > 0 ? $this->infoAqua[$sku]['ivaParaCompras'] : 1.1;
            $salesPriceWithoutVat = $precio / $ivaDeCompra;
            if (isset($productsPrices[$sku]['fulfillment_price'])) {
                $grossMargin = round(($salesPriceWithoutVat - $productsPrices[$sku]['fulfillment_price']) / $salesPriceWithoutVat * 100, 2);
            } else {
                $coste = $this->infoAqua[$sku]['costeConIva'] / $ivaDeCompra;
                $grossMargin = $this->calculateGrossMargin(
                    $coste,
                    $precio / (1 + ((float)$producto['iva'] / 100)),
                    $producto['peso']
                );
            }

            $producto['custom_label_4'] = $googleFeed->obtieneEtiquetaDeMargen($grossMargin, $producto['price']);

            $googleFeed->agregaProducto($producto);

            if (isset($packs[$sku])) {
                foreach ($packs[$sku] as $pack) {
                    if (in_array($pack['id_pack'], $productosProhibidos)
                        || in_array(explode('-', $pack['id_pack'])[1], $combinacionesDesactivadas)
                    ) {
                        continue;
                    }

                    $packAsProduct = $producto;

                    $packAsProduct['sku'] = $pack['id_pack'];
                    $packAsProduct['quantity'] = $pack['quantity'];
                    $packAsProduct['peso'] = round($this->infoAqua[$sku]['peso'] * $pack['quantity'], 2);
                    if (stripos($categoria, 'alimentaci') !== false) {
                        $nombrePack = $pack['quantity'] . 'x' . $nombreProducto . ' ¡Pack Ahorro!';
                    } else {
                        $nombrePack = str_replace("Formato:", "", ucwords(strtolower(trim($this->infoAqua[$sku]['nombre']))));
                    }

                    $packAsProduct['name'] = $nombrePack . $this->getEtiquetasParaNombreProducto($packAsProduct['sku']);

                    if (array_key_exists($packAsProduct['sku'], $feedAlternativeNamesProduct)) {
                        $packAsProduct['name'] = $feedAlternativeNamesProduct[$packAsProduct['sku']];
                    }

                    if (array_key_exists($packAsProduct['sku'], $imagenesPersonalizadas)) {
                        $packAsProduct['image'] = $imagenesPersonalizadas[$packAsProduct['sku']];
                    }

                    $packAsProduct['price'] = $productsPrices[$packAsProduct['sku']]['sales_price'] ?? 0;
                    $packAsProduct['pvp'] = round($producto['pvp'] * $pack['quantity'], 2);

                    // hay packs que estan en la tabla pym_packs pero que ya no existen como producto en prestashop
                    if ($packAsProduct['price'] == 0 || $packAsProduct['pvp'] == 0) {
                        continue;
                    }

                    if ($packAsProduct['pvp'] < $packAsProduct['price']) {
                        $packAsProduct['pvp'] = $packAsProduct['price'];
                    }

                    if (stripos($categoria, 'alimentaci') !== false) {
                        $nombreProducto = round((float)$this->infoAqua[$sku]['peso'], 2) . "Kg " . $producto['name'];
                        $packAsProduct['unit_pricing_measure'] = $packAsProduct['peso'] . " kg";
                    }

                    $packAsProduct['gastosEnvio'] = $googleFeed->getGastosEnvio($packAsProduct['price']);

                    $packAsProduct['url'] = $this->urlGenerator->getProductLink(
                        ProductCode::fromSKU($packAsProduct['sku']),
                        $shop,
                        $producto['category_rewrite'],
                        $producto['product_rewrite']
                    );
                    //$pack['url'] = Context::getContext()->link->getProductLink($tokens[0], null, null, null, $lang, $shop, $tokens[1]);
                    if (in_array($pack['id_pack'], $cuponesQueSoloAparecenDesdeGS)) {
                        $packAsProduct['url'] .= '?' . md5('utm_gs') . '=1';
                    }

                    if (array_key_exists($pack['id_pack'], $cuponesAplicadosDirectamenteEnGS)) {
                        if (strpos('?', $packAsProduct['url']) === false) {
                            $packAsProduct['url'] .= '?';
                        }
                        $packAsProduct['url'] .= md5('utm_gs_dto') . '=' .
                            ($cuponesAplicadosDirectamenteEnGS[$pack['id_pack']]['tipo'] === 'porcentaje' ? $cuponesAplicadosDirectamenteEnGS[$pack['id_pack']]['valor'] : 0);
                    }

                    // $pack['custom_label_0'] = $this->getCustomLabel0($packs[$sku]['id_pack']);
                    $packAsProduct['custom_label_0'] = $producto['custom_label_0'];
                    $packAsProduct['custom_label_1'] = $this->getCustomLabel1($producto['sku']);
                    $packAsProduct['custom_label_2'] = $this->getCustomLabel2($pack['id_pack']);
                    $packAsProduct['custom_label_3'] = $availability; // para la disponibilidad se coge el producto que va dentro del pack

                    $precioPack = $packAsProduct['price'];
                    if (array_key_exists($packAsProduct['sku'], $this->productosConPrecioEspecial)) {
                        // los productos con precio especial se le calcula el margen con el descuento original no con el de special price
                        $precioPack = $packAsProduct['pvp'] * (1 - ($this->productosConPrecioEspecial[$packAsProduct['sku']]['old_discount'] / 100));
                    }

                    if (array_key_exists($pack['id_pack'], $cuponesAplicadosDirectamenteEnGS)) {
                        if ($cuponesAplicadosDirectamenteEnGS[$pack['id_pack']]['tipo'] === 'porcentaje') {
                            $packAsProduct['price'] = round($packAsProduct['price'] * (1 - ($cuponesAplicadosDirectamenteEnGS[$pack['id_pack']]['valor'] / 100)), 2);
                        } else {
                            $packAsProduct['price'] = round($packAsProduct['price'] - $cuponesAplicadosDirectamenteEnGS[$pack['id_pack']]['valor'], 2);
                        }
                    }

                    $salesPriceWithoutVat = $precioPack / $ivaDeCompra;
                    if (isset($productsPrices[$packAsProduct['sku']]['fulfillment_price'])) {
                        $grossMargin = round(($salesPriceWithoutVat - $productsPrices[$packAsProduct['sku']]['fulfillment_price']) / $salesPriceWithoutVat * 100, 2);
                    } else {
                        $coste = $this->infoAqua[$sku]['costeConIva'] / $ivaDeCompra;
                        $grossMargin = $this->calculateGrossMargin(
                            $coste,
                            $precio / (1 + ((float)$producto['iva'] / 100)),
                            $producto['peso'],
                            (int)$pack['quantity']
                        );
                    }

                    $packAsProduct['custom_label_4'] = $googleFeed->obtieneEtiquetaDeMargen($grossMargin, $packAsProduct['price']);

                    //print_r($pack);
                    $googleFeed->agregaPack($packAsProduct);

                }
            }
        }

        $googleFeed->closeFeed();

        if (GoogleDebugMode::off()) {
            $this->marcarEnAquaTodosLosProductosDelFeed($googleFeed->getArrayOfSkusIncluded());
        }

        $this->totalCountProducts = $googleFeed->getTotalProductos();

        return $googleFeed->getFeed();
    }

    private function resetProductsInFeed(): void
    {
        $this->commandBus->execute('kpy.command.google.reset_products_count');
    }

    private function marcarEnAquaTodosLosProductosDelFeed(array $skus): void
    {
        $this->commandBus->execute('kpy.command.google.set_products_as_included', ['skus' => $skus]);
    }


    public function getCustomLabel0(string $sku): string
    {
        return in_array($sku, $this->provider->getTopProducts()) ? 'top' : 'resto';
    }

    public function getCustomLabel1(string $sku): string
    {
        if (!array_key_exists($sku, $this->priceShapeInfo)) {
            return 'COMPETITIVO';
        }

        return $this->priceShapeInfo[$sku]['caro'] === 'no' ? 'COMPETITIVO' : 'NO_COMPETITIVO';
    }

    public function getCustomLabel2(string $sku): string
    {
        [$id, $attr] = explode('-', $sku);

        // comprueba si el sku es el mayor formato (sin ser pack) del producto
        if (in_array((int)$attr, $this->combinacionesMayoresFormatosPienso, true)) {
            return 'formato_grande';
        }

        if (in_array($sku, $this->idPacks)) {
            return 'pack';
        }

        return 'resto';
    }

    public function getCustomLabel3(string $sku, bool $stock_sync): string
    {

        if (in_array($sku, $this->productosEnRoturaSinStock)) {
            return 'roturas';
        }

        if (array_key_exists($sku, $this->infoAqua) && $this->infoAqua[$sku]['stock'] < 1) {
            return 'out of stock';
        }


        return 'in stock';
    }

    public function calculateGrossMargin(float $productCostPrice, float $salesPriceWithoutVat, float $weight, int $units = 1): float
    {
        $costs = $productCostPrice
            + ($productCostPrice * 0.06) // comisión de preparación por pedido de NEFTYS
            + $this->calculatorShippingCost->calculateShippingCostByWeightWithSavedConfiguration($weight * $units);

        return round(($salesPriceWithoutVat - $costs) / $salesPriceWithoutVat * 100, 2);
    }


    public function getFirstImageUrl(int $productId, string $link_rewrite, Shop $shop): string
    {
        if (array_key_exists($productId, $this->imagenes)) {
            [$firstImage,] = $this->imagenes[$productId];
            return $this->urlGenerator->getImageLink($firstImage, $shop, $link_rewrite);
        }

        return '';
    }


    public function getCategoria($sku, $mascota): string
    {
        if (trim($this->infoAqua[$sku]['grupoLogistico']) === 'BOSKE'
            || stripos(trim($this->infoAqua[$sku]['grupoLogistico']), 'saco') !== false
            || stripos(trim($this->infoAqua[$sku]['grupoLogistico']), 'GRANDE') !== false
            || stripos(trim($this->infoAqua[$sku]['grupoLogistico']), 'MEDIANO') !== false
            || stripos(trim($this->infoAqua[$sku]['grupoLogistico']), 'PEQUE') !== false
            || stripos(trim($this->infoAqua[$sku]['grupoLogistico']), 'MINI') !== false
            || stripos(trim($this->infoAqua[$sku]['grupoLogistico']), 'HUMEDO') !== false
            || stripos(trim($this->infoAqua[$sku]['grupoLogistico']), 'SNACK') !== false
        ) {
            return sprintf('Alimentación %s', $mascota ?? 'Perro');
        }

        $id = strstr($sku, '-', true);

        if (in_array($id, $this->antiparasitarios)) {
            return 'Antiparasitarios';
        }

        if (trim($this->infoAqua[$sku]['grupoLogistico']) === 'FARMACOLOGICOS'
            || trim($this->infoAqua[$sku]['grupoLogistico']) === 'AUDEVARD'
            || trim($this->infoAqua[$sku]['grupoLogistico']) === 'CHAMPU'
        ) {
            return 'Farmacologicos';
        }

        return 'accesorios';
    }

    public function getEtiquetasParaNombreProducto($sku): string
    {
        $etiquetas = '';

        if (array_key_exists($sku, $this->productosConRegalos)) {
            $etiquetas .= ' con ' . $this->productosConRegalos[$sku];
        }

        if (array_key_exists($sku, $this->productosConPrecioEspecial) && !$this->provider->esAniversario()) {
            $etiquetas .= ' ¡-' . ceil($this->productosConPrecioEspecial[$sku]['special_discount']) . '%Dto Precio Especial!';
        }

        if ($this->provider->esBlackFriday()) {
            $etiquetas = ' Black Friday';
        }

        if ($this->provider->esAniversario()) {
            $etiquetas = ' Descuento Especial Aniversario';
        }

        return $etiquetas;
    }

    /**
     * @throws KpyCommandNotFoundException
     */
    public function totalPreviousProducts(): int
    {
        return $this->commandBus->execute('kpy.command.google.count_previous_products');
    }

    public function totalCountProducts(): int
    {
        return $this->totalCountProducts;
    }
}
