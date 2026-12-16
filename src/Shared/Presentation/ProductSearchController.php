<?php

namespace App\Shared\Presentation;

use App\Shared\Bus\Query\KpyQueryBus;
use App\Shared\Domain\Exception\KpyException;
use App\Shared\Domain\Service\JsonResponseGenerator;
use App\Shared\Domain\Service\Policy\Context\RequestPolicyContext;
use App\Shared\Domain\Service\Policy\MandatoryParamsRequestPolicy;
use App\Shared\Domain\Service\Policy\RequestPolicy;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/search/product', name: 'app_product_search_', host: 'app.%kpy.base_domain%')]
final class ProductSearchController extends AbstractController
{
    public function __construct(
        private readonly JsonResponseGenerator $jsonResponseGenerator,
        private readonly KpyQueryBus           $queryBus,
    )
    {
    }

    #[Route('/aqua', name: 'aqua', methods: 'POST')]
    public function aquaSearch(Request $request, MandatoryParamsRequestPolicy $policy): JsonResponse
    {
        try {
            $policy->apply(new RequestPolicyContext($request, [
                RequestPolicy::MANDATORY_PARAMS => ['query']
            ]));

            return $this->jsonResponseGenerator->success([
                'products' => $this->queryBus->fetch(
                    'kpy.shared.query.aqua_product_search', $request->getPayload()->all())
            ]);

        } catch (KpyException $exception) {
            return $this->jsonResponseGenerator->success();
        }
    }
}
