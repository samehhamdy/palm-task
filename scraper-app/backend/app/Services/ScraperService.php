<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ScraperException;
use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Services\Scraper\Fetchers\HttpFetcherManager;
use App\Services\Scraper\Parsers\ProductParserInterface;
use App\Services\Scraper\UrlNormalizer;
use Symfony\Component\DomCrawler\Crawler;
use Throwable;

/**
 * Orchestrates the dynamic scraping pipeline.
 *
 * Responsibilities are fully delegated to collaborators:
 *
 *   - HttpFetcherManager: transport + fallback chain (Guzzle / Node / proxy).
 *   - UniversalCompositeParser: JSON-LD -> OpenGraph -> generic CSS parsing.
 *   - UrlNormalizer: canonical URL scrubbing.
 *   - ProductRepositoryInterface: persistence.
 */
class ScraperService
{
    public function __construct(
        protected HttpFetcherManager $fetcherManager,
        protected ProductParserInterface $parser,
        protected UrlNormalizer $urlNormalizer,
        protected ProductRepositoryInterface $productRepository,
    ) {
    }

    /**
     * Scrape a single eCommerce product page and persist it.
     *
     * @throws \RuntimeException when the page cannot be fetched or parsed
     */
    public function scrapeProduct(string $url, bool $useProxy = false): Product
    {
        $cleanUrl = $this->urlNormalizer->normalize($url);

        try {
            $html = $this->fetcherManager->fetch($cleanUrl, ['use_proxy' => $useProxy]);
        } catch (Throwable $e) {
            throw new ScraperException('Unable to fetch the product page: '.$e->getMessage(), 0, $e);
        }

        $dto = $this->parser->parse(new Crawler($html, $cleanUrl), $html, $cleanUrl);

        if (! $dto->isValid()) {
            throw new ScraperException(
                'Could not extract a valid product (non-empty title and positive price) from the provided URL.'
            );
        }

        return $this->productRepository->updateOrCreate(
            ['title' => (string) $dto->title],
            [
                'price' => $dto->price,
                'currency' => $dto->currency ?? config('scraper.currency.default', 'EGP'),
                'image_url' => $dto->imageUrl,
            ]
        );
    }
}
