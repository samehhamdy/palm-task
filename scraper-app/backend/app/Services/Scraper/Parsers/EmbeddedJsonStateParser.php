<?php

declare(strict_types=1);

namespace App\Services\Scraper\Parsers;

/**
 * Extracts price / currency from inline JSON state snippets embedded in the
 * raw HTML: Amazon (displayPrice, priceAmount, landingPrice) and Jumia's
 * window.__STORE__ blob.
 *
 * Kept separate from the selector-driven GenericCssParser so the regex
 * heuristics can be unit-tested and evolved independently.
 */
final class EmbeddedJsonStateParser
{
    /**
     * Amazon inline price state (displayPrice, landPrice, etc.), then Jumia's
     * __STORE__ blob, then generic "price": "EGP xx.xx" / rawPrice snippets.
     * @throws \JsonException
     */
    public function extractPrice(string $html): float
    {
        $patterns = (array) config('scraper.parsers.embedded_json.price_patterns', []);

        foreach ($patterns as $pattern) {
            if (! preg_match_all($pattern, $html, $matches)) {
                continue;
            }

            foreach ($matches[1] as $rawPrice) {
                $price = ParsingUtilities::cleanPriceString(html_entity_decode((string) $rawPrice, ENT_QUOTES | ENT_HTML5));
                if ($price > 0.0) {
                    return $price;
                }
            }
        }

        $storePattern = (string) config('scraper.parsers.embedded_json.store_blob_pattern', '/window\.__STORE__\s*=\s*(\{.*?});/s');
        if (preg_match($storePattern, $html, $storeMatch)) {
            $store = json_decode($storeMatch[1], true, 512, JSON_THROW_ON_ERROR);
            if (is_array($store)) {
                $productPath = (string) config('scraper.parsers.embedded_json.store_product_path', 'products.0.prices.rawPrice');
                $rawPrice = data_get($store, $productPath);
                if ($rawPrice !== null) {
                    $val = ParsingUtilities::cleanPriceString((string) $rawPrice);
                    if ($val > 0.0) {
                        return $val;
                    }
                }
            }
        }

        $rawPricePattern = (string) config('scraper.parsers.embedded_json.raw_price_pattern', '/"rawPrice"\s*:\s*"([0-9,]+(?:\.[0-9]{1,2})?)"/i');
        if (preg_match($rawPricePattern, $html, $matches)) {
            $val = ParsingUtilities::cleanPriceString($matches[1]);
            if ($val > 0.0) {
                return $val;
            }
        }

        $defaultCurrency = (string) config('scraper.currency.default', 'EGP');
        $priceWithCurrencyPattern = '/"price"\s*:\s*"' . preg_quote($defaultCurrency, '/') . '\s*([0-9,]+(?:\.[0-9]{1,2})?)"/i';
        if (preg_match($priceWithCurrencyPattern, $html, $matches)) {
            $val = ParsingUtilities::cleanPriceString($matches[1]);
            if ($val > 0.0) {
                return $val;
            }
        }

        return 0.00;
    }

    /**
     * Inline JSON state currency snippets.
     */
    public function extractCurrency(string $html): ?string
    {
        $patterns = (array) config('scraper.parsers.embedded_json.currency_patterns', []);

        foreach ($patterns as $pattern) {
            if (! preg_match_all($pattern, $html, $matches)) {
                continue;
            }

            foreach ($matches[1] as $rawCurrency) {
                $currency = ParsingUtilities::normalizeCurrencyCode($rawCurrency);
                if ($currency !== null) {
                    return $currency;
                }
            }
        }

        return null;
    }
}
