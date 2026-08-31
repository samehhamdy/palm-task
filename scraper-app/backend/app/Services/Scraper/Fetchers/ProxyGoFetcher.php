<?php

declare(strict_types=1);

namespace App\Services\Scraper\Fetchers;

use App\Services\BrowserHeadersFactory;
use App\Services\ProxyClientService;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use RuntimeException;

/**
 * Routes the request through a proxy obtained from the Go proxy microservice.
 *
 * Success / failure is reported back so the microservice can keep its
 * round-robin health state accurate. On any failure a RuntimeException is
 * thrown so the HttpFetcherManager falls back to a direct connection.
 */
class ProxyGoFetcher implements HttpFetcherInterface
{
    protected ProxyClientService $proxyClient;

    protected BrowserHeadersFactory $headersFactory;

    public function __construct(
        ProxyClientService $proxyClient,
        BrowserHeadersFactory $headersFactory
    ) {
        $this->proxyClient = $proxyClient;
        $this->headersFactory = $headersFactory;
    }

    public function fetch(string $url, array $options = []): string
    {
        $proxy = $this->proxyClient->getNextProxy();

        if ($proxy === null) {
            throw new RuntimeException('No proxy available from the proxy microservice.');
        }

        $httpClient = new Client([
            'timeout' => (float) config('scraper.timeouts.http.timeout', 25.0),
            'connect_timeout' => (float) config('scraper.timeouts.http.connect_timeout', 12.0),
            'allow_redirects' => true,
            'http_errors' => false,
            'verify' => (bool) config('scraper.http.verify_tls', true),
        ]);

        try {
            $response = $httpClient->get($url, [
                RequestOptions::HEADERS => $this->headersFactory->build(false),
                RequestOptions::PROXY => $proxy->address,
                RequestOptions::CONNECT_TIMEOUT => (float) config('scraper.proxy.connect_timeout', 3.5),
                RequestOptions::TIMEOUT => (float) config('scraper.proxy.timeout', 8.0),
            ]);

            $statusCode = $response->getStatusCode();
            if ($statusCode >= 400) {
                throw new RuntimeException("Proxy returned HTTP status {$statusCode}");
            }

            $this->proxyClient->reportStatus($proxy->id, true, "HTTP Status {$statusCode}");

            return $response->getBody()->getContents();
        } catch (GuzzleException|RuntimeException $e) {
            $this->proxyClient->reportStatus($proxy->id, false, $e->getMessage());
            throw new RuntimeException('Proxy fetch failed: '.$e->getMessage(), 0, $e);
        }
    }

    public function supports(string $url, array $options = []): bool
    {
        return (bool) ($options['use_proxy'] ?? false);
    }
}
