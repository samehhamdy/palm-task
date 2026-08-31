<?php

declare(strict_types=1);

namespace App\Services\Scraper\Parsers;

use App\DTOs\ScrapedProductDTO;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Metadata parser for OpenGraph and Twitter Card tags.
 *
 * Extracts og:title / twitter:title, product or og price amount + currency,
 * and og:image / twitter:image (including the secure_url variant).
 */
final class OpenGraphParser implements ProductParserInterface
{
    public function parse(Crawler $crawler, string $html, string $pageUrl): ScrapedProductDTO
    {
        $titleKeys = (array) config('scraper.parsers.open_graph.title_keys', ['og:title', 'twitter:title']);
        $priceKeys = (array) config(
            'scraper.parsers.open_graph.price_keys',
            ['product:price:amount', 'og:price:amount']
        );
        $currencyKeys = (array) config(
            'scraper.parsers.open_graph.currency_keys',
            ['product:price:currency', 'og:price:currency']
        );
        $imageKeys = (array) config(
            'scraper.parsers.open_graph.image_keys',
            ['og:image:secure_url', 'og:image', 'twitter:image']
        );

        $title = $this->firstMetaContent($crawler, $titleKeys);
        $price = ParsingUtilities::cleanPriceString(
            $this->firstMetaContent($crawler, $priceKeys) ?? ''
        );
        $currency = ParsingUtilities::normalizeCurrencyCode(
            $this->firstMetaContent($crawler, $currencyKeys)
        );
        $image = $this->firstMetaContent($crawler, $imageKeys);

        return new ScrapedProductDTO(
            title: $title,
            price: $price > 0.0 ? $price : null,
            currency: $currency,
            imageUrl: $image !== null ? ParsingUtilities::resolveAbsoluteUrl($image, $pageUrl) : null,
        );
    }

    /**
     * Return the content of the first matching meta tag, trying the `property`
     * attribute first and falling back to `name`.
     *
     * @param  array<int, string>  $keys
     */
    protected function firstMetaContent(Crawler $crawler, array $keys): ?string
    {
        foreach ($keys as $key) {
            $node = $crawler->filter('meta[property="'.addslashes($key).'"]')->first();
            if ($node->count() === 0) {
                $node = $crawler->filter('meta[name="'.addslashes($key).'"]')->first();
            }

            if ($node->count() === 0) {
                continue;
            }

            $content = $node->attr('content');
            if ($content !== null && trim($content) !== '') {
                return trim($content);
            }
        }

        return null;
    }
}
