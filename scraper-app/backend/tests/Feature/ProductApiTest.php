<?php

namespace Tests\Feature;

use App\Exceptions\ScraperException;
use App\Models\Product;
use App\Services\ProxyClientService;
use App\Services\Scraper\Fetchers\GuzzleFetcher;
use App\Services\Scraper\Fetchers\HttpFetcherManager;
use App\Services\Scraper\Fetchers\NodeFetcher;
use App\Services\Scraper\Fetchers\ProxyGoFetcher;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_HTML = <<<'HTML'
    <html>
        <body>
            <article class="product_main">
                <h1>Test Scraped Product</h1>
                <p class="price_color">£51.77</p>
            </article>
        </body>
    </html>
    HTML;

    public function test_can_get_empty_products_list(): void
    {
        $response = $this->getJson('/api/products');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'count' => 0,
                'data' => [],
            ]);
    }

    public function test_can_get_populated_products_list(): void
    {
        $this->product();

        $response = $this->getJson('/api/products');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'count' => 1,
            ])
            ->assertJsonFragment([
                'title' => 'Test Wireless Headphones',
                'price' => '129.99',
                'currency' => 'EGP',
            ]);
    }

    public function test_can_get_single_product(): void
    {
        $product = $this->product();

        $this->getJson('/api/products/'.$product->id)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.title', 'Test Wireless Headphones');
    }

    public function test_show_returns_404_json_for_missing_product(): void
    {
        $this->getJson('/api/products/999999')
            ->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Product not found',
            ]);
    }

    public function test_scrape_validation_requires_valid_url(): void
    {
        $response = $this->postJson('/api/products/scrape', [
            'url' => 'not-a-valid-url',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['errors' => ['url']]);
    }

    public function test_scrape_validation_rejects_invalid_proxy_flag(): void
    {
        $response = $this->postJson('/api/products/scrape', [
            'url' => 'https://example.com/product',
            'use_proxy' => 'not-a-bool',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['errors' => ['use_proxy']]);
    }

    public function test_scrape_persists_product_and_returns_201(): void
    {
        $this->fakeFetcherReturning(self::VALID_HTML);

        $this->postJson('/api/products/scrape', [
            'url' => 'https://books.toscrape.com/catalogue/a-light-in-the-attic_1000/index.html',
        ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.title', 'Test Scraped Product')
            ->assertJsonPath('data.price', '51.77');

        $this->assertDatabaseHas('products', ['title' => 'Test Scraped Product']);
    }

    public function test_scrape_returns_sanitized_error_when_fetch_fails(): void
    {
        $this->fakeFetcherFailing();

        $response = $this->postJson('/api/products/scrape', [
            'url' => 'https://example.com/blocked',
        ]);

        $response->assertStatus(500)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['message']);

        $this->assertStringContainsString('Scraping failed.', (string) $response->json('message'));
    }

    public function test_seed_demo_scrapes_configured_urls(): void
    {
        $this->fakeFetcherReturning(self::VALID_HTML);
        config(['scraper.demo_urls' => [
            'https://books.toscrape.com/catalogue/a-light-in-the-attic_1000/index.html',
        ]]);

        $this->postJson('/api/products/seed-demo')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('scraped', 1)
            ->assertJsonPath('errors', []);

        $this->assertDatabaseHas('products', ['title' => 'Test Scraped Product']);
    }

    public function test_proxy_status_reports_unreachable_when_microservice_is_down(): void
    {
        $mock = new MockHandler([
            new ConnectException('connection refused', new Request('GET', 'http://proxy.test/api/health')),
        ]);
        $this->app->instance(ProxyClientService::class, new ProxyClientService(
            new Client(['handler' => HandlerStack::create($mock)])
        ));

        $this->getJson('/api/proxy-health')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('proxy_microservice.status', 'unreachable');
    }

    protected function product(): Product
    {
        return Product::create([
            'title' => 'Test Wireless Headphones',
            'price' => 129.99,
            'currency' => 'EGP',
            'image_url' => 'https://images.example.com/headphones.jpg',
        ]);
    }

    protected function fakeFetcherReturning(string $html): void
    {
        $guzzle = new class($html) extends GuzzleFetcher
        {
            public function __construct(private readonly string $content) {}

            public function fetch(string $url, array $options = []): string
            {
                return $this->content;
            }
        };

        $node = new class($html) extends NodeFetcher
        {
            public function __construct(private readonly string $content) {}

            public function fetch(string $url, array $options = []): string
            {
                return $this->content;
            }
        };

        $this->app->instance(HttpFetcherManager::class, new HttpFetcherManager(
            $guzzle,
            $node,
            $this->neverProxy(),
        ));
    }

    protected function fakeFetcherFailing(): void
    {
        $guzzle = new class extends GuzzleFetcher
        {
            public function __construct() {}

            public function fetch(string $url, array $options = []): string
            {
                throw new \RuntimeException('simulated TLS block');
            }
        };

        $node = new class extends NodeFetcher
        {
            public function __construct() {}

            public function fetch(string $url, array $options = []): string
            {
                throw new \RuntimeException('simulated TLS block');
            }
        };

        $this->app->instance(HttpFetcherManager::class, new HttpFetcherManager(
            $guzzle,
            $node,
            $this->neverProxy(),
        ));
    }

    protected function neverProxy(): ProxyGoFetcher
    {
        return new class extends ProxyGoFetcher
        {
            public function __construct() {}

            public function fetch(string $url, array $options = []): string
            {
                throw new ScraperException('proxy should not be used');
            }

            public function supports(string $url, array $options = []): bool
            {
                return false;
            }
        };
    }
}
