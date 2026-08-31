<?php

declare(strict_types=1);

namespace App\Services\Scraper\Parsers;

use Symfony\Component\DomCrawler\Crawler;

/**
 * Amazon-specific price extraction from the visible markup.
 *
 * Amazon splits the visible price into whole + fraction spans without an
 * offscreen value (e.g. "EGP 399 . 00"); this class reassembles those into a
 * single numeric price. Strikethrough list prices (a-text-price) are skipped.
 */
final class AmazonPriceExtractor
{
    /**
     * Reassemble Amazon's split whole/fraction price markup.
     */
    public function extractComposedPrice(Crawler $crawler): float
    {
        $containerSelectors = (array) config('scraper.parsers.amazon_price.container_selectors', []);

        foreach ($containerSelectors as $selector) {
            if ($crawler->filter($selector)->count() === 0) {
                continue;
            }

            foreach ($crawler->filter($selector) as $node) {
                $priceNode = new Crawler($node);
                $class = $node->attributes->getNamedItem('class')->nodeValue ?? '';
                if (str_contains($class, 'a-text-price')) {
                    continue;
                }

                if ($priceNode->filter('.a-price-whole')->count() === 0) {
                    continue;
                }

                $whole = trim($priceNode->filter('.a-price-whole')->first()->text(''));
                $fraction = $priceNode->filter('.a-price-fraction')->count() > 0
                    ? trim($priceNode->filter('.a-price-fraction')->first()->text(''))
                    : '';

                if ($whole === '') {
                    continue;
                }

                $candidate = rtrim($whole, "., \t\n\r\0\x0B");
                if ($fraction !== '' && preg_match('/^\d{1,2}$/', $fraction)) {
                    $candidate .= '.'.$fraction;
                }

                $price = ParsingUtilities::cleanPriceString($candidate);
                if ($price > 0.0) {
                    return $price;
                }
            }
        }

        return 0.00;
    }
}
