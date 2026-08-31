<?php

declare(strict_types=1);

namespace App\Services\Scraper\Fetchers;

/**
 * Contract for any transport used to retrieve the raw HTML of a product page.
 *
 * Implementations must either return the page body as a string or throw a
 * \RuntimeException so the HttpFetcherManager can transparently fall back to
 * the next fetcher in the chain.
 */
interface HttpFetcherInterface
{
    /**
     * Fetch the HTML body of the given URL.
     *
     * @param  array{use_proxy?: bool, timeout?: float|int, connect_timeout?: float|int, retries?: int}  $options
     *
     * @throws \RuntimeException when the page cannot be retrieved
     */
    public function fetch(string $url, array $options = []): string;

    /**
     * Whether this fetcher should be considered for the given request.
     *
     * @param  array{use_proxy?: bool}  $options
     */
    public function supports(string $url, array $options = []): bool;
}
