<?php

declare(strict_types=1);

namespace App\Services\Scraper\Parsers;

use App\DTOs\ScrapedProductDTO;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Contract for a parser that extracts product data from an HTML document.
 *
 * Parsers never throw on missing data — they return a (possibly partially
 * filled) ScrapedProductDTO which the UniversalCompositeParser merges.
 */
interface ProductParserInterface
{
    public function parse(Crawler $crawler, string $html, string $pageUrl): ScrapedProductDTO;
}
