<?php

namespace App\Shared\Domain\Service;

use App\Shared\Domain\Exception\KpyDistrivetAPIClientException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

readonly class DistrivetAPIClient
{

    public function __construct(
        private HttpClientInterface $client,
        private CacheInterface      $cache,
        #[Autowire('%env(DISTRIVET_API_CLIENT_ID)%')]
        private string              $clientId,
        #[Autowire('%env(DISTRIVET_API_CLIENT_SECRET)%')]
        private string              $clientSecret,
        #[Autowire('%env(DISTRIVET_API_BASE_URL)%')]
        private string              $baseUrl,
        #[Autowire('%env(DISTRIVET_API_AUTH_URL)%')]
        private string              $apiAuthPath,
    )
    {
    }

    /**
     * @throws KpyDistrivetAPIClientException
     */
    private function getAccessToken(bool $useCache = true): string
    {
        return $this->cache->get('distrivet_access_token', function (ItemInterface $item, bool &$save) use ($useCache) {
            // si se establece false no se guardará el resultado del callback en la caché
            $save = $useCache;

            $accessTokenResponse = $this->executeRequestAccessToken();
            $item->expiresAfter((int)$accessTokenResponse['expires_in'] - 30);

            return $accessTokenResponse['access_token'];
        });

    }
    /**
     * @throws KpyDistrivetAPIClientException
     */
    private function executeRequestAccessToken(): array
    {
        try {
            $response = $this->client->request('POST', $this->apiAuthPath,
                [
                    'auth_basic' => [$this->clientId, $this->clientSecret],
                    'body' => [
                        'grant_type' => 'client_credentials',
                        'scope' => 'api/orders api/stocks api/products api/shipments api/invoices',
                    ]
                ]
            );

            if ($response->getStatusCode() !== 200) {
                throw new KpyDistrivetAPIClientException($response->getContent(), $response->getStatusCode());
            }

            return $response->toArray();

        } catch (RedirectionExceptionInterface|DecodingExceptionInterface|ClientExceptionInterface|TransportExceptionInterface|ServerExceptionInterface $e) {
            throw new KpyDistrivetAPIClientException($e->getResponse()->toArray(false)['message'] ?? '', $e->getCode(), $e);
        }
    }

    /**
     * @throws KpyDistrivetAPIClientException
     */
    public function getInvoice(string $invoiceNumber): array
    {
        try {
            $response = $this->client->request('GET', $this->baseUrl . '/v1/invoices/' . $invoiceNumber, [
                'auth_bearer' => $this->getAccessToken(),
            ]);

            if ($response->getStatusCode() !== 200) {
                $error = $response->toArray();
                throw new KpyDistrivetAPIClientException($error['error_msg'], $error['error_code']);
            }

            return $response->toArray();

        } catch (RedirectionExceptionInterface|DecodingExceptionInterface|ClientExceptionInterface|TransportExceptionInterface|ServerExceptionInterface $e) {
            throw new KpyDistrivetAPIClientException( $e->getResponse()->toArray(false)['error_msg'] ?? '', $e->getCode(), $e);
        }
    }
}
