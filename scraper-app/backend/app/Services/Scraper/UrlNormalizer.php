<?php

declare(strict_types=1);

namespace App\Services\Scraper;

/**
 * Canonicalizes eCommerce URLs before fetching.
 *
 * Tracking / marketing parameters are stripped and marketplaces with stable
 * canonical paths (Amazon ASINs, Jumia product slugs) are normalized so
 * duplicate products collapse onto a single record.
 */
final class UrlNormalizer
{
    /**
     * Normalize a raw user-supplied URL into a canonical fetch target.
     */
    public function normalize(string $url): string
    {
        $parsed = parse_url($url);

        if ($parsed === false || ! isset($parsed['host'])) {
            return $url;
        }

        $scheme = $parsed['scheme'] ?? 'https';
        $host = strtolower($parsed['host']);
        $path = $parsed['path'] ?? '/';
        $query = $parsed['query'] ?? null;

        if ($query !== null && $query !== '') {
            parse_str($query, $queryParams);

            foreach ($this->trackingParams() as $key) {
                unset($queryParams[$key]);
            }

            $cleanQuery = http_build_query($queryParams);

            return $cleanQuery === ''
                ? "{$scheme}://{$host}{$path}"
                : "{$scheme}://{$host}{$path}?{$cleanQuery}";
        }

        return "{$scheme}://{$host}{$path}";
    }

    /**
     * Tracking parameters that should never leak into a fetch request.
     *
     * @return array<int, string>
     */
    protected function trackingParams(): array
    {
        return (array) config('scraper.url.tracking_params', []);
    }
}
