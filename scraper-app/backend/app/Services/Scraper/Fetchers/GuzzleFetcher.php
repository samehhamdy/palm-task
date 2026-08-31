<?php

declare(strict_types=1);

namespace App\Services\Scraper\Fetchers;

use App\Services\BrowserHeadersFactory;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Default fetcher built on Guzzle (cURL). Rotates realistic browser headers
 * and retries transient network failures. Fails hard (RuntimeException) so the
 * manager can move on to the Node / proxy fallbacks.
 */
class GuzzleFetcher implements HttpFetcherInterface
{
    protected Client $httpClient;

    protected BrowserHeadersFactory $headersFactory;

    public function __construct(BrowserHeadersFactory $headersFactory)
    {
        $this->headersFactory = $headersFactory;

        $this->httpClient = new Client([
            'timeout' => (float) config('scraper.http.timeout', 25.0),
            'connect_timeout' => (float) config('scraper.http.connect_timeout', 12.0),
            'allow_redirects' => true,
            'http_errors' => false,
            'verify' => (bool) config('scraper.http.verify_tls', true),
        ]);
    }

    public function fetch(string $url, array $options = []): string
    {
        $retries = (int) ($options['retries'] ?? config('scraper.http.retries', 2));
        $lastException = null;

        for ($attempt = 1; $attempt <= $retries; $attempt++) {
            try {
                $response = $this->httpClient->get($url, [
                    RequestOptions::HEADERS => $this->headersFactory->build(),
                    RequestOptions::CONNECT_TIMEOUT => (float) ($options['connect_timeout'] ?? config('scraper.http.connect_timeout', 12.0)),
                    RequestOptions::TIMEOUT => (float) ($options['timeout'] ?? config('scraper.http.timeout', 25.0)),
                ]);

                $statusCode = $response->getStatusCode();
                if ($statusCode >= 400) {
                    throw new RuntimeException("Failed to fetch product page. HTTP status code: {$statusCode}");
                }

                return $response->getBody()->getContents();
            } catch (GuzzleException|RuntimeException $e) {
                $lastException = $e;
                Log::warning("GuzzleFetcher attempt {$attempt}/{$retries} for {$url} failed: {$e->getMessage()}");

                if ($attempt < $retries) {
                    usleep((int) config('scraper.http.backoff_ms', 300) * 1000);
                }
            }
        }

        throw new RuntimeException(
            "Network error while fetching after {$retries} attempts: ".($lastException?->getMessage() ?? 'Unknown error'),
            0,
            $lastException
        );
    }

    public function supports(string $url, array $options = []): bool
    {
        return true;
    }
}
