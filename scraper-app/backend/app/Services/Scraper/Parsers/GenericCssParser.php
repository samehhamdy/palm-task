<?php

declare(strict_types=1);

namespace App\Services\Scraper\Parsers;

use App\DTOs\ScrapedProductDTO;
use JsonException;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Fallback DOM parser driven entirely by the CSS selectors declared in
 * `config/scraper.php`.
 *
 * Used when a page provides neither Schema.org JSON-LD nor OpenGraph metadata
 * (custom stores, legacy templates, etc.). Also handles Amazon's split
 * whole/fraction price markup and inline JSON state snippets (Jumia __STORE__,
 * Amazon displayPrice) found inside otherwise markup-only pages.
 */
final class GenericCssParser implements ProductParserInterface
{
    public function __construct(
        protected AmazonPriceExtractor $amazonPriceExtractor = new AmazonPriceExtractor,
        protected EmbeddedJsonStateParser $embeddedJsonStateParser = new EmbeddedJsonStateParser,
    ) {
    }

    /**
     * @throws JsonException
     */
    public function parse(Crawler $crawler, string $html, string $pageUrl): ScrapedProductDTO
    {
        $selectors = (array) config('scraper.css.selectors', []);

        $title = $this->extractTitle(
            $crawler,
            (array) ($selectors['title'] ?? []),
            (array) config('scraper.css.ignored_titles', [])
        );

        $price = $this->extractPrice($crawler, (array) ($selectors['price'] ?? []), $html);
        $currency = $this->extractCurrency($crawler, (array) ($selectors['currency'] ?? []), $html, $pageUrl);
        $image = $this->extractImage($crawler, (array) ($selectors['image'] ?? []), $pageUrl);

        return new ScrapedProductDTO(
            title: $title,
            price: $price > 0.0 ? $price : null,
            currency: $currency,
            imageUrl: $image,
        );
    }

    /**
     * First non-empty title across the configured selectors.
     *
     * @param  array<int, string>  $selectors
     * @param  array<int, string>  $ignored
     */
    protected function extractTitle(Crawler $crawler, array $selectors, array $ignored): ?string
    {
        foreach ($selectors as $selector) {
            if ($crawler->filter($selector)->count() === 0) {
                continue;
            }

            foreach ($crawler->filter($selector) as $node) {
                $node = new Crawler($node);
                $raw = ParsingUtilities::isMetaSelector($selector)
                    ? $node->attr('content')
                    : $node->text();

                $cleaned = ParsingUtilities::cleanText($raw);
                $minLength = (int) config('scraper.parsers.title.min_length', 3);
                if ($cleaned === null
                    || mb_strlen($cleaned) < $minLength
                    || in_array(strtolower($cleaned), $ignored, true)
                ) {
                    continue;
                }

                return $cleaned;
            }
        }

        return null;
    }

    /**
     * Price extraction: CSS selectors, then Amazon whole/fraction spans, then
     * inline JSON state snippets.
     *
     * @param array<int, string> $selectors
     * @throws JsonException
     */
    protected function extractPrice(Crawler $crawler, array $selectors, string $html): float
    {
        foreach ($selectors as $selector) {
            if ($crawler->filter($selector)->count() === 0) {
                continue;
            }

            $node = $crawler->filter($selector)->first();
            $raw = ParsingUtilities::isMetaSelector($selector)
                ? $node->attr('content')
                : ($node->attr('data-price') ?: $node->text());

            $cleaned = ParsingUtilities::cleanPriceString($raw ?? '');
            if ($cleaned > 0.0) {
                return $cleaned;
            }
        }

        $composed = $this->amazonPriceExtractor->extractComposedPrice($crawler);
        if ($composed > 0.0) {
            return $composed;
        }

        return $this->embeddedJsonStateParser->extractPrice($html);
    }

    /**
     * Currency extraction: CSS selectors, then inline JSON state, then a host
     * hint from the configurable market map.
     *
     * @param  array<int, string>  $selectors
     */
    protected function extractCurrency(Crawler $crawler, array $selectors, string $html, string $pageUrl): ?string
    {
        foreach ($selectors as $selector) {
            if ($crawler->filter($selector)->count() === 0) {
                continue;
            }

            $node = $crawler->filter($selector)->first();
            $raw = ParsingUtilities::isMetaSelector($selector)
                ? $node->attr('content')
                : ($node->attr('data-currency') ?: $node->text());

            $currency = ParsingUtilities::normalizeCurrencyCode($raw);
            if ($currency !== null) {
                return $currency;
            }
        }

        $embedded = $this->embeddedJsonStateParser->extractCurrency($html);
        return $embedded ?? $this->inferCurrencyFromHost($pageUrl);
    }

    /**
     * Image extraction from the configured selectors, incl. Amazon's dynamic
     * image data attribute.
     *
     * @param array<int, string> $selectors
     * @throws JsonException
     */
    protected function extractImage(Crawler $crawler, array $selectors, string $pageUrl): ?string
    {
        foreach ($selectors as $selector) {
            if ($crawler->filter($selector)->count() === 0) {
                continue;
            }

            $node = $crawler->filter($selector)->first();

            if (ParsingUtilities::isMetaSelector($selector)) {
                $content = $node->attr('content');
                if ($content !== null && $content !== '') {
                    return ParsingUtilities::resolveAbsoluteUrl($content, $pageUrl);
                }
            }

            // Amazon dynamic image JSON: {"https://...":[500,500]}
            $dynamicJson = $node->attr('data-a-dynamic-image');
            if ($dynamicJson !== null && $dynamicJson !== '') {
                $decoded = json_decode($dynamicJson, true, 512, JSON_THROW_ON_ERROR);
                if (is_array($decoded) && $decoded !== []) {
                    $url = array_key_first($decoded);
                    if (is_string($url) && $url !== '') {
                        return ParsingUtilities::resolveAbsoluteUrl($url, $pageUrl);
                    }
                }
            }

            $src = $node->attr('data-old-hires')
                ?: ($node->attr('src') ?: ($node->attr('data-src') ?: $node->attr('data-zoom-image')));

            if ($src !== null && $src !== '') {
                return ParsingUtilities::resolveAbsoluteUrl($src, $pageUrl);
            }
        }

        return null;
    }

    /**
     * Fallback currency inference from the configured host mapping.
     */
    protected function inferCurrencyFromHost(string $pageUrl): ?string
    {
        $host = strtolower(parse_url($pageUrl, PHP_URL_HOST) ?? '');
        return array_find(
            (array)config('scraper.currency.host_map', []),
            fn($currency, $fragment) => $fragment !== '' && str_contains($host, strtolower($fragment))
        );
    }
}
