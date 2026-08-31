<?php

declare(strict_types=1);

namespace App\Services\Scraper\Parsers;

/**
 * Shared, side-effect-free helpers used across all parsers for normalizing
 * price strings, currency codes and relative image URLs.
 */
final class ParsingUtilities
{
    /**
     * Collapse whitespace and trim a raw text fragment.
     */
    public static function cleanText(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        $cleaned = trim((string) preg_replace('/\s+/', ' ', $text));

        return $cleaned === '' ? null : $cleaned;
    }

    /**
     * Parse a float out of messy price strings such as "$ 29.99",
     * "EGP 1,250.00", "£51.77" or "1.250,50" (European format).
     */
    public static function cleanPriceString(string $rawPrice): float
    {
        $clean = preg_replace('/[^\d.,]/', '', $rawPrice);
        if ($clean === null || $clean === '') {
            return 0.00;
        }

        // Convert European format (1.250,50) to standard (1250.50) when applicable.
        if (str_contains($clean, ',') && str_contains($clean, '.')) {
            if (strrpos($clean, ',') > strrpos($clean, '.')) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif (str_contains($clean, ',')) {
            // Decide whether the comma is a decimal or thousands separator.
            if (strlen(substr(strrchr($clean, ','), 1)) === 2) {
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        }

        return round((float) $clean, 2);
    }

    /**
     * Convert currency symbols / labels / codes into ISO 4217 codes.
     */
    public static function normalizeCurrencyCode(?string $rawCurrency): ?string
    {
        if ($rawCurrency === null) {
            return null;
        }

        $cleaned = html_entity_decode($rawCurrency, ENT_QUOTES | ENT_HTML5);
        $cleaned = str_replace(["\xc2\xa0", '&nbsp;'], ' ', $cleaned);
        $cleaned = trim((string) preg_replace('/\s+/', ' ', $cleaned));

        if ($cleaned === '') {
            return null;
        }

        $upper = strtoupper($cleaned);
        $isoCodes = (array) config('scraper.parsers.currency.iso_codes', []);
        $isoPattern = '/\b(' . implode('|', array_map('preg_quote', $isoCodes)) . ')\b/';
        if (preg_match($isoPattern, $upper, $matches)) {
            return $matches[1];
        }

        $symbolMap = (array) config('scraper.parsers.currency.symbol_map', []);

        foreach ($symbolMap as $symbol => $currency) {
            if (str_contains($cleaned, $symbol)) {
                return $currency;
            }
        }

        return null;
    }

    /**
     * Resolve relative URLs (e.g. "../media/cache/img.jpg" or "//cdn/x.png")
     * against a base page URL.
     */
    public static function resolveAbsoluteUrl(string $relativeUrl, string $baseUrl): string
    {
        if (str_starts_with($relativeUrl, 'http://') || str_starts_with($relativeUrl, 'https://')) {
            return $relativeUrl;
        }

        if (str_starts_with($relativeUrl, '//')) {
            return 'https:'.$relativeUrl;
        }

        $baseParsed = parse_url($baseUrl);
        if ($baseParsed === false) {
            return $relativeUrl;
        }

        $scheme = $baseParsed['scheme'] ?? 'https';
        $host = $baseParsed['host'] ?? '';
        $port = isset($baseParsed['port']) ? ':'.$baseParsed['port'] : '';
        $path = $baseParsed['path'] ?? '/';

        if (str_starts_with($relativeUrl, '/')) {
            return "{$scheme}://{$host}{$port}{$relativeUrl}";
        }

        // Relative path resolution.
        $dir = dirname($path);
        if ($dir === '.') {
            $dir = '';
        }
        $fullPath = rtrim($dir, '/').'/'.ltrim($relativeUrl, '/');

        // Resolve '../' and './'.
        $parts = [];
        foreach (explode('/', $fullPath) as $segment) {
            if ($segment === '..') {
                array_pop($parts);
            } elseif ($segment !== '.' && $segment !== '') {
                $parts[] = $segment;
            }
        }

        return "{$scheme}://{$host}{$port}/".implode('/', $parts);
    }

    /**
     * Whether a raw CSS selector targets an HTML meta tag.
     */
    public static function isMetaSelector(string $selector): bool
    {
        return str_starts_with($selector, 'meta');
    }
}
