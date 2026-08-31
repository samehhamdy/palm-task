<?php

declare(strict_types=1);

namespace App\Services\Scraper\Parsers;

use App\DTOs\ScrapedProductDTO;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;
use Throwable;

/**
 * Chain-of-responsibility aggregate parser.
 *
 * Runs the specialized parsers in order — JSON-LD (structured data), OpenGraph
 * (metadata) and Generic CSS (markup fallback) — merging each partial result
 * into a single ScrapedProductDTO. Stops as soon as the DTO is complete
 * (non-empty title + valid price), so richer sources win while later parsers
 * only fill remaining gaps.
 */
final class UniversalCompositeParser implements ProductParserInterface
{
    public function __construct(
        protected ProductParserInterface $jsonLdParser,
        protected ProductParserInterface $openGraphParser,
        protected ProductParserInterface $cssParser,
    ) {}

    public function parse(Crawler $crawler, string $html, string $pageUrl): ScrapedProductDTO
    {
        $merged = new ScrapedProductDTO;

        foreach ([$this->jsonLdParser, $this->openGraphParser, $this->cssParser] as $parser) {
            try {
                $merged = $merged->merge($parser->parse($crawler, $html, $pageUrl));
            } catch (Throwable $e) {
                Log::warning(
                    'Parser '.get_class($parser)." failed for {$pageUrl}: {$e->getMessage()}"
                );
            }

            if ($merged->isValid()) {
                break;
            }
        }

        return $merged;
    }
}
