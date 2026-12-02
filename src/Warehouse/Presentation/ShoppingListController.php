<?php

namespace App\Warehouse\Presentation;

use App\Shared\Domain\Exception\KpyException;
use App\Shared\Domain\Service\JsonResponseGenerator;
use App\Shared\Domain\ValueObject\ProductCode;
use App\Warehouse\Domain\ValueObject\ShoppingListProduct;
use App\Warehouse\Infrastructure\Persistence\Repository\AquaShoppingListProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

#[Route('/shoppinglist', name: 'warehouse_shopping_list_', host: 'app.%kpy.base_domain%')]
class ShoppingListController extends AbstractController
{
    public function __construct(
        private readonly JsonResponseGenerator             $jsonResponseGenerator,
        private readonly AquaShoppingListProductRepository $shoppingListProductRepository,
    )
    {
    }

    #[Route(name: 'list')]
    public function index(): Response
    {
        return $this->render('warehouse/shoppinglist/index.html.twig', [
            'products' => $this->shoppingListProductRepository->findAll(),
        ]);
    }

    #[Route('/product', name: 'product_add', methods: 'POST')]
    public function addProduct(
        Request               $request,
        DenormalizerInterface $denormalizer
    ): JsonResponse
    {
        if ($request->getContentTypeFormat() !== 'json') {
            return $this->jsonResponseGenerator->error('Format incorrect', Response::HTTP_BAD_REQUEST);
        }

        try {
            $product = $denormalizer->denormalize(
                $request->getPayload()->all(),
                ShoppingListProduct::class,
                null, [
                AbstractObjectNormalizer::ENABLE_TYPE_CONVERSION => true,
            ]);

            $this->shoppingListProductRepository->add($product);

            return $this->jsonResponseGenerator->success();

        } catch (KpyException $exception) {
            return $this->jsonResponseGenerator->fromException($exception);
        }
    }

    #[Route('/product/{sku}', name: 'product_remove', methods: 'DELETE')]
    public function removeProduct(string $sku): JsonResponse
    {
        try {
            $product = new ShoppingListProduct(ProductCode::fromSKU($sku));
            $this->shoppingListProductRepository->remove($product);

            return $this->jsonResponseGenerator->success();

        } catch (KpyException $exception) {
            return $this->jsonResponseGenerator->fromException($exception);
        }
    }

}
