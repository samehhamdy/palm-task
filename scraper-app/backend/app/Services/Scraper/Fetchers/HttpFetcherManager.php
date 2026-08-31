<?php

declare(strict_types=1);

namespace App\Services\Scraper\Fetchers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Chain-of-responsibility coordinator for HTTP transport.
 *
 * Order of attempts:
 *
 *   1. ProxyGoFetcher - only when the caller opts into the proxy service.
 *   2. GuzzleFetcher - default cURL transport with rotated headers.
 *   3. NodeFetcher - last-resort for TLS-fingerprinted CDNs.
 *
 * For hosts listed under `scraper.node.required_hosts` (Akamai-protected
 * marketplaces such as noon.com), the chain skips Guzzle and goes straight to
 * the Node fetcher, since cURL connections are silently dropped.
 */
final class HttpFetcherManager
{
    public function __construct(
        protected GuzzleFetcher $guzzleFetcher,
        protected NodeFetcher $nodeFetcher,
        protected ProxyGoFetcher $proxyGoFetcher,
    ) {}

    /**
     * Fetch the HTML of the given URL, transparently rotating through the
     * available fetchers until one succeeds.
     *
     * @param  array{use_proxy?: bool, timeout?: float|int, connect_timeout?: float|int, retries?: int}  $options
     *
     * @throws RuntimeException when every configured fetcher fails
     */
    public function fetch(string $url, array $options = []): string
    {
        $useProxy = (bool) ($options['use_proxy'] ?? false);
        $chain = $this->buildChain($useProxy);

        $lastException = null;

        foreach ($chain as $fetcher) {
            if (! $fetcher->supports($url, $options)) {
                continue;
            }

            try {
                return $fetcher->fetch($url, $options);
            } catch (Throwable $e) {
                $lastException = $e;
                Log::warning('Fetcher '.get_class($fetcher)." failed for {$url}: {$e->getMessage()}");
            }
        }

        throw new RuntimeException(
            'Failed to fetch '.$url.' after all available fetchers: '.($lastException?->getMessage() ?? 'unknown error'),
            0,
            $lastException
        );
    }

    /**
     * Assemble the ordered fetcher chain for a given URL.
     *
     * @return array<int, HttpFetcherInterface>
     */
    protected function buildChain(bool $useProxy): array
    {
        $chain = [];
        if ($useProxy) {
            $chain[] = $this->proxyGoFetcher;
        }
        $chain[] = $this->guzzleFetcher;
        $chain[] = $this->nodeFetcher;
        return $chain;
    }
}
