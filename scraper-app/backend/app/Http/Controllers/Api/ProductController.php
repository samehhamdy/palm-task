<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\ScraperException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreScrapeRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Services\ScraperService;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
        protected ScraperService $scraperService,
    ) {}

    /**
     * Display a listing of stored products.
     */
    public function index(): JsonResponse
    {
        $products = $this->productRepository->all();

        return response()->json([
            'success' => true,
            'count' => $products->count(),
            'data' => ProductResource::collection($products),
        ]);
    }

    /**
     * Display the specified product.
     */
    public function show(Product $product): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new ProductResource($product),
        ]);
    }

    /**
     * Scrape product details from a given URL and store in database.
     */
    public function scrape(StoreScrapeRequest $request): JsonResponse
    {
        $product = $this->scraperService->scrapeProduct(
            url: (string) $request->validated('url'),
            useProxy: $request->boolean('use_proxy'),
        );

        return response()->json([
            'success' => true,
            'message' => 'Product scraped and saved successfully',
            'data' => new ProductResource($product),
        ], 201);
    }

    /**
     * Seed sample live eCommerce products for demonstration.
     */
    public function seedDemo(): JsonResponse
    {
        $urls = (array) config('scraper.demo_urls', []);

        $scraped = [];
        $errors = [];

        foreach ($urls as $url) {
            try {
                $scraped[] = $this->scraperService->scrapeProduct((string) $url);
            } catch (ScraperException $e) {
                $errors[] = ['url' => $url, 'error' => $e->getMessage()];
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Demo products scraping completed',
            'scraped' => count($scraped),
            'errors' => $errors,
            'data' => ProductResource::collection($this->productRepository->all()),
        ]);
    }
}
