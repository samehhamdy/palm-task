<?php

declare(strict_types=1);

namespace App\Services\Scraper\Parsers;

use App\DTOs\ScrapedProductDTO;
use JsonException;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Structured-data parser for Schema.org JSON-LD.
 *
 * Locates Product nodes (including inside `@graph` and nested containers),
 * then extracts the name, image and offer price(s) / currency. Handles single
 * offers, offer lists and low/high price ranges, ignoring strikethrough list
 * prices when a real selling price is present.
 */
final class JsonLdParser implements ProductParserInterface
{
    /**
     * @throws JsonException
     */
    public function parse(Crawler $crawler, string $html, string $pageUrl): ScrapedProductDTO
    {
        $title = null;
        $price = null;
        $currency = null;
        $image = null;

        foreach ($crawler->filter('script[type="application/ld+json"]') as $script) {
            $decoded = json_decode($script->textContent, true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($decoded)) {
                continue;
            }

            $this->walk($decoded, $title, $price, $currency, $image);

            if ($title !== null && $price !== null) {
                break;
            }
        }

        return new ScrapedProductDTO(
            title: $title,
            price: $price,
            currency: $currency,
            imageUrl: $this->resolveImage($image, $pageUrl),
        );
    }

    /**
     * Recursively traverse the decoded JSON-LD graph.
     *
     * @param array $node
     * @param string|null $title
     * @param float|null $price
     * @param string|null $currency
     * @param mixed $image
     */
    protected function walk(
        array $node,
        ?string &$title,
        ?float &$price,
        ?string &$currency,
        mixed &$image
    ): void {
        if (array_is_list($node)) {
            foreach ($node as $item) {
                if (is_array($item)) {
                    $this->walk($item, $title, $price, $currency, $image);
                }
            }

            return;
        }

        $type = strtolower($this->nodeType($node));

        if (str_contains($type, 'product')) {
            if ($title === null && isset($node['name']) && is_string($node['name'])) {
                $title = ParsingUtilities::cleanText($node['name']);
            }

            if ($image === null && isset($node['image'])) {
                $image = $this->firstImageValue($node['image']);
            }

            if (isset($node['offers'])) {
                $this->scanOffer($node['offers'], $price, $currency);
            }
        }

        if ($type === 'offer' && ($price === null || $currency === null)) {
            $this->scanOffer($node, $price, $currency);
        }

        $traversalKeys = (array) config(
            'scraper.parsers.json_ld.traversal_keys',
            ['@graph', 'mainEntity', 'itemListElement', 'hasPart']
        );
        foreach ($traversalKeys as $key) {
            if (isset($node[$key]) && is_array($node[$key])) {
                $this->walk($node[$key], $title, $price, $currency, $image);
            }
        }
    }

    /**
     * Extract a selling price and currency from an Offer (or AggregateOffer).
     */
    protected function scanOffer(mixed $offer, ?float &$price, ?string &$currency): void
    {
        if (! is_array($offer)) {
            return;
        }

        if (array_is_list($offer)) {
            foreach ($offer as $item) {
                if (is_array($item)) {
                    $this->scanOffer($item, $price, $currency);
                }
            }

            return;
        }

        if ($price === null) {
            $offerPriceFields = (array) config(
                'scraper.parsers.json_ld.offer_price_fields',
                ['price', 'lowPrice', 'highPrice']
            );
            foreach ($offerPriceFields as $field) {
                if (! isset($offer[$field])) {
                    continue;
                }
                $candidate = ParsingUtilities::cleanPriceString((string) $offer[$field]);
                if ($candidate > 0.0) {
                    $price = $candidate;
                    break;
                }
            }
        }

        if ($currency === null && isset($offer['priceCurrency'])) {
            $currency = ParsingUtilities::normalizeCurrencyCode((string) $offer['priceCurrency']);
        }

        $offerNestedKeys = (array) config('scraper.parsers.json_ld.offer_nested_keys', ['offers', 'itemOffered']);
        foreach ($offerNestedKeys as $key) {
            if (isset($offer[$key]) && is_array($offer[$key])) {
                $this->scanOffer($offer[$key], $price, $currency);
            }
        }

        // priceSpecification is only consulted when no concrete price was found
        // (avoids mistaking a strikethrough/list price for the selling price).
        if ($price === null && isset($offer['priceSpecification']) && is_array($offer['priceSpecification'])) {
            $this->scanOffer($offer['priceSpecification'], $price, $currency);
        }
    }

    /**
     * Normalize a JSON-LD
     * @param array $node
     * @return string
     */
    protected function nodeType(array $node): string
    {
        $type = $node['@type'] ?? '';
        return implode(' ', array_map('strval', (array) $type));
    }

    /**
     * Accept a string URL, an ImageObject (array or object), or a list of
     * image objects/URLs.
     */
    protected function firstImageValue(mixed $image): mixed
    {
        if (is_string($image)) {
            return $image;
        }

        if (! is_array($image) && ! is_object($image)) {
            return null;
        }

        // ImageObject: {"@type":"ImageObject","contentUrl":[...],"thumbnailUrl":[...]}
        if ($this->isImageObject($image)) {
            return $this->extractUrlFromImageObject($image);
        }

        // List of images: ["url", {"url":"..."}, ...]
        if (is_array($image) && array_is_list($image)) {
            foreach ($image as $candidate) {
                if (is_string($candidate) && $candidate !== '') {
                    return $candidate;
                }
                if (is_array($candidate) && isset($candidate['url']) && is_string($candidate['url'])) {
                    return $candidate['url'];
                }
                if (is_object($candidate) && isset($candidate->url) && is_string($candidate->url)) {
                    return $candidate->url;
                }
            }
        }

        return null;
    }

    /**
     * Check whether a value looks like a Schema.org ImageObject.
     */
    protected function isImageObject(mixed $node): bool
    {
        if (is_array($node)) {
            return isset($node['@type']) && str_contains((string) $node['@type'], 'ImageObject');
        }

        return is_object($node) && isset($node->{'@type'}) && str_contains((string) $node->{'@type'}, 'ImageObject');
    }

    /**
     * Extract the first URL from an ImageObject's contentUrl / thumbnailUrl / url.
     */
    protected function extractUrlFromImageObject(mixed $node): ?string
    {
        $imageProperties = (array) config(
            'scraper.parsers.json_ld.image_properties',
            ['contentUrl', 'thumbnailUrl', 'url']
        );
        foreach ($imageProperties as $prop) {
            $val = is_array($node) ? ($node[$prop] ?? null) : ($node->{$prop} ?? null);

            if ($val === null) {
                continue;
            }

            if (is_string($val) && $val !== '') {
                return $val;
            }

            if (is_array($val)) {
                foreach ($val as $item) {
                    if (is_string($item) && $item !== '') {
                        return $item;
                    }
                }
            }
        }

        return null;
    }

    protected function resolveImage(mixed $image, string $pageUrl): ?string
    {
        if (! is_string($image) || trim($image) === '') {
            return null;
        }

        return ParsingUtilities::resolveAbsoluteUrl(trim($image), $pageUrl);
    }
}
