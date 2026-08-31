<?php

namespace Tests\Unit;

use App\DTOs\ScrapedProductDTO;
use App\Services\Scraper\Fetchers\GuzzleFetcher;
use App\Services\Scraper\Fetchers\HttpFetcherManager;
use App\Services\Scraper\Fetchers\NodeFetcher;
use App\Services\Scraper\Fetchers\ProxyGoFetcher;
use App\Services\Scraper\Parsers\GenericCssParser;
use App\Services\Scraper\Parsers\JsonLdParser;
use App\Services\Scraper\Parsers\OpenGraphParser;
use App\Services\Scraper\Parsers\UniversalCompositeParser;
use App\Services\Scraper\UrlNormalizer;
use Symfony\Component\DomCrawler\Crawler;
use Tests\TestCase;

class ScraperServiceTest extends TestCase
{
    /**
     * ------------------- ScrapedProductDTO -------------------
     */
    public function test_dto_is_valid_when_title_and_positive_price_present(): void
    {
        $dto = new ScrapedProductDTO(title: 'Vale Product', price: 129.99);

        $this->assertTrue($dto->isValid());
    }

    public function test_dto_is_invalid_without_price(): void
    {
        $dto = new ScrapedProductDTO(title: 'Title Only', price: null);

        $this->assertFalse($dto->isValid());
    }

    public function test_dto_is_invalid_with_zero_or_negative_price(): void
    {
        $this->assertFalse((new ScrapedProductDTO(title: 'Free', price: 0.00))->isValid());
        $this->assertFalse((new ScrapedProductDTO(title: 'Negative', price: -5.0))->isValid());
    }

    public function test_dto_merge_fills_gaps_preferring_existing_fields(): void
    {
        $primary = new ScrapedProductDTO(title: 'Existing Title', price: null, currency: 'USD');
        $fallback = new ScrapedProductDTO(title: null, price: 49.90, currency: 'EGP', imageUrl: 'https://img/x.jpg');

        $merged = $primary->merge($fallback);

        $this->assertSame('Existing Title', $merged->title);
        $this->assertSame(49.90, $merged->price);
        $this->assertSame('USD', $merged->currency); // first-wins
        $this->assertSame('https://img/x.jpg', $merged->imageUrl);
    }

    /**
     * ------------------- Parsing pipeline -------------------
     */
    public function test_extracts_amazon_composed_price_without_offscreen_text(): void
    {
        $html = <<<'HTML'
        <html>
            <body>
                <span id="productTitle">Charmaine Cotton Women Black Large</span>
                <div id="corePriceDisplay_desktop_feature_div">
                    <span class="a-price priceToPay" data-a-size="xl" data-a-color="base">
                        <span aria-hidden="true">
                            <span class="a-price-symbol">EGP</span>
                            <span class="a-price-whole">399</span>
                            <span class="a-price-decimal">.</span>
                            <span class="a-price-fraction">00</span>
                        </span>
                    </span>
                </div>
            </body>
        </html>
        HTML;

        $dto = $this->parse($html, 'https://www.amazon.eg/dp/B0H8ML84KC');

        $this->assertSame('Charmaine Cotton Women Black Large', $dto->title);
        $this->assertSame(399.00, $dto->price);
        $this->assertSame('EGP', $dto->currency);
    }

    public function test_prefers_amazon_buy_box_price_over_list_price(): void
    {
        $html = <<<'HTML'
        <html>
            <body>
                <span id="productTitle">Amazon Product With Discount</span>
                <div id="corePriceDisplay_desktop_feature_div">
                    <span class="a-price a-text-price" data-a-strike="true">
                        <span class="a-offscreen">EGP 999.00</span>
                    </span>
                    <span class="a-price priceToPay">
                        <span class="a-offscreen">EGP 449.50</span>
                    </span>
                </div>
            </body>
        </html>
        HTML;

        $dto = $this->parse($html, 'https://www.amazon.eg/dp/B0H8ML84KC');

        $this->assertSame(449.50, $dto->price);
        $this->assertSame('EGP', $dto->currency);
    }

    public function test_extracts_json_ld_price_with_currency_text(): void
    {
        $html = <<<'HTML'
        <html>
            <head>
                <script type="application/ld+json">
                    {
                        "@context": "https://schema.org",
                        "@type": "Product",
                        "name": "JSON-LD Amazon Product",
                        "offers": {
                            "@type": "Offer",
                            "price": "EGP 512.75",
                            "priceCurrency": "EGP"
                        }
                    }
                </script>
            </head>
            <body></body>
        </html>
        HTML;

        $dto = $this->parse($html, 'https://www.amazon.eg/dp/B0H8ML84KC');

        $this->assertSame('JSON-LD Amazon Product', $dto->title);
        $this->assertSame(512.75, $dto->price);
        $this->assertSame('EGP', $dto->currency);
    }

    public function test_extracts_image_from_json_ld_image_object(): void
    {
        $html = <<<'HTML'
        <html>
            <head>
                <script type="application/ld+json">
                    {
                        "@context": "https://schema.org",
                        "@type": "Product",
                        "name": "Jumia Style Product",
                        "image": {
                            "@type": "ImageObject",
                            "name": "Product Image",
                            "contentUrl": ["https://eg.jumia.is/unsafe/fit-in/680x680/product/1.jpg"],
                            "thumbnailUrl": ["https://eg.jumia.is/unsafe/fit-in/150x150/product/1.jpg"]
                        },
                        "offers": {
                            "@type": "Offer",
                            "price": "700.00",
                            "priceCurrency": "EGP"
                        }
                    }
                </script>
            </head>
            <body></body>
        </html>
        HTML;

        $dto = $this->parse($html, 'https://www.jumia.com.eg/product-123.html');

        $this->assertSame('Jumia Style Product', $dto->title);
        $this->assertSame(700.00, $dto->price);
        $this->assertSame('EGP', $dto->currency);
        $this->assertSame('https://eg.jumia.is/unsafe/fit-in/680x680/product/1.jpg', $dto->imageUrl);
    }

    public function test_extracts_json_ld_low_price_from_aggregate_offer_in_graph(): void
    {
        $html = <<<'HTML'
        <html>
            <head>
                <script type="application/ld+json">
                    {
                        "@context": "https://schema.org",
                        "@graph": [
                            {
                                "@type": "Product",
                                "name": "JSON-LD Graph Product",
                                "image": ["https://cdn.example.com/graph.jpg"],
                                "offers": {
                                    "@type": "AggregateOffer",
                                    "lowPrice": "10",
                                    "highPrice": "12",
                                    "priceCurrency": "GBP"
                                }
                            }
                        ]
                    }
                </script>
            </head>
            <body></body>
        </html>
        HTML;

        $dto = $this->parse($html, 'https://shop.example.com/p/1');

        $this->assertSame('JSON-LD Graph Product', $dto->title);
        $this->assertSame(10.00, $dto->price);
        $this->assertSame('GBP', $dto->currency);
        $this->assertSame('https://cdn.example.com/graph.jpg', $dto->imageUrl);
    }

    public function test_json_ld_ignores_strikethrough_list_price(): void
    {
        $html = <<<'HTML'
        <html>
            <head>
                <script type="application/ld+json">
                    {
                        "@type": "Product",
                        "name": "Noon Toner",
                        "offers": {
                            "@type": "Offer",
                            "price": 225,
                            "priceCurrency": "EGP",
                            "priceSpecification": {
                                "@type": "UnitPriceSpecification",
                                "priceType": "https://schema.org/StrikethroughPrice",
                                "price": 440
                            }
                        }
                    }
                </script>
            </head>
            <body></body>
        </html>
        HTML;

        $dto = $this->parse($html, 'https://www.noon.com/egypt-en/x/1/p/');

        $this->assertSame(225.00, $dto->price);
    }

    public function test_extracts_symbol_currency_from_generic_price(): void
    {
        $html = <<<'HTML'
        <html>
            <body>
                <article class="product_main">
                    <h1>A Light in the Attic</h1>
                    <p class="price_color">£51.77</p>
                </article>
            </body>
        </html>
        HTML;

        $dto = $this->parse($html, 'https://books.toscrape.com/catalogue/a-light-in-the-attic_1000/index.html');

        $this->assertSame('A Light in the Attic', $dto->title);
        $this->assertSame(51.77, $dto->price);
        $this->assertSame('GBP', $dto->currency);
    }

    public function test_noon_page_uses_clean_json_ld_title_over_noisy_og_title(): void
    {
        $html = <<<'HTML'
        <html>
            <head>
                <meta property="og:title" content="Dermaelle Dermaelle Gentle Exfoliating &amp; Radiance Glycolic Acid Toner 350ml | Best Price Egypt | Cairo, Giza"/>
                <script type="application/ld+json">
                    {
                        "@type": "Product",
                        "name": "Dermaelle Gentle Exfoliating & Radiance Glycolic Acid Toner 350ml",
                        "offers": {
                            "@type": "Offer",
                            "price": 225,
                            "priceCurrency": "EGP"
                        }
                    }
                </script>
            </head>
            <body>
                <h1><span>Dermaelle Gentle Exfoliating & Radiance Glycolic Acid Toner 350ml</span></h1>
            </body>
        </html>
        HTML;

        $dto = $this->parse($html, 'https://www.noon.com/egypt-en/dermaelle-gentle-exfoliating-radiance-glycolic-acid-toner-350ml/ZCF90116585B514D7D897Z/p/');

        $this->assertSame('Dermaelle Gentle Exfoliating & Radiance Glycolic Acid Toner 350ml', $dto->title);
        $this->assertSame(225.00, $dto->price);
        $this->assertSame('EGP', $dto->currency);
    }

    public function test_css_fallback_extracts_title_from_h1_span(): void
    {
        $html = <<<'HTML'
        <html>
            <body>
                <h1><span>Shopify Style Product Title</span></h1>
                <meta property="product:price:amount" content="88.00"/>
                <meta property="product:price:currency" content="USD"/>
            </body>
        </html>
        HTML;

        $dto = $this->parse($html, 'https://myshop.myshopify.com/products/widget');

        $this->assertSame('Shopify Style Product Title', $dto->title);
        $this->assertSame(88.00, $dto->price);
    }

    /**
     * ------------------- UrlNormalizer -------------------
     */
    public function test_normalize_amazon_url_to_canonical_asin(): void
    {
        $normalizer = new UrlNormalizer;

        $this->assertSame(
            'https://www.amazon.eg/dp/B0H8ML84KC',
            $normalizer->normalize('https://www.amazon.eg/Charmaine-Cotton-Women-Black-Large/dp/B0H8ML84KC?ref=xx&dib=yyy&pd_rd_r=zzz&psc=1')
        );
    }

    public function test_normalize_jumia_url_strips_query_string(): void
    {
        $normalizer = new UrlNormalizer;

        $this->assertSame(
            'https://www.jumia.com.eg/x-product-sku-123456.html',
            $normalizer->normalize('https://www.jumia.com.eg/x-product-sku-123456.html?utm_source=google&ref=ppp')
        );
    }

    public function test_normalize_generic_url_strips_tracking_params_only(): void
    {
        $normalizer = new UrlNormalizer;

        $this->assertSame(
            'https://shop.example.com/p/123?sku=AB42',
            $normalizer->normalize('https://shop.example.com/p/123?sku=AB42&utm_medium=cpc&gclid=X&ref=zzz')
        );
    }

    public function test_normalize_noon_url_preserves_o_param(): void
    {
        $normalizer = new UrlNormalizer;

        $this->assertSame(
            'https://www.noon.com/egypt-en/product/XYZ/p/?o=edef9ac5ce3d063f',
            $normalizer->normalize('https://www.noon.com/egypt-en/product/XYZ/p/?o=edef9ac5ce3d063f')
        );
    }

    /**
     * ------------------- HttpFetcherManager -------------------
     */
    public function test_routes_protected_host_directly_to_node_fetcher(): void
    {
        config(['scraper.node.required_hosts' => ['noon.com']]);

        $manager = new HttpFetcherManager(
            $this->failingGuzzle(),
            $this->returningNode('<html data-fetcher="node"></html>'),
            $this->neverProxy(),
        );

        $html = $manager->fetch('https://www.noon.com/egypt-en/x/1/p/');

        $this->assertSame('<html data-fetcher="node"></html>', $html);
    }

    public function test_falls_back_to_node_fetcher_when_guzzle_fails(): void
    {
        config(['scraper.node.required_hosts' => []]);

        $guzzle = $this->failingGuzzle();
        $manager = new HttpFetcherManager(
            $guzzle,
            $this->returningNode('<html data-fetcher="node"></html>'),
            $this->neverProxy(),
        );

        $html = $manager->fetch('https://shop.example.com/p/1');

        $this->assertSame('<html data-fetcher="node"></html>', $html);
        $this->assertTrue($guzzle->called);
    }

    public function test_uses_proxy_fetcher_when_use_proxy_requested(): void
    {
        config(['scraper.node.required_hosts' => []]);

        $proxy = $this->returningProxy('<html data-fetcher="proxy"></html>');
        $manager = new HttpFetcherManager(
            $this->failingGuzzle(),
            $this->returningNode('<html data-fetcher="node"></html>'),
            $proxy,
        );

        $html = $manager->fetch('https://shop.example.com/p/1', ['use_proxy' => true]);

        $this->assertSame('<html data-fetcher="proxy"></html>', $html);
        $this->assertTrue($proxy->called);
    }

    public function test_throws_when_all_fetchers_fail(): void
    {
        config(['scraper.node.required_hosts' => []]);

        $manager = new HttpFetcherManager(
            $this->failingGuzzle(),
            $this->failingNode(),
            $this->neverProxy(),
        );

        $this->expectException(\RuntimeException::class);

        $manager->fetch('https://shop.example.com/p/1');
    }

    /**
     * ------------------- Helpers -------------------
     */
    protected function parse(string $html, string $pageUrl): ScrapedProductDTO
    {
        $crawler = new Crawler($html, $pageUrl);

        return $this->compositeParser()->parse($crawler, $html, $pageUrl);
    }

    protected function compositeParser(): UniversalCompositeParser
    {
        return new UniversalCompositeParser(
            new JsonLdParser,
            new OpenGraphParser,
            new GenericCssParser,
        );
    }

    protected function failingGuzzle(): GuzzleFetcher
    {
        return new class extends GuzzleFetcher
        {
            public bool $called = false;

            public function __construct() {}

            public function fetch(string $url, array $options = []): string
            {
                $this->called = true;

                throw new \RuntimeException('simulated TLS block');
            }

            public function supports(string $url, array $options = []): bool
            {
                return true;
            }
        };
    }

    protected function returningNode(string $html): NodeFetcher
    {
        return new class($html) extends NodeFetcher
        {
            public function __construct(private readonly string $content) {}

            public function fetch(string $url, array $options = []): string
            {
                return $this->content;
            }

            public function supports(string $url, array $options = []): bool
            {
                return true;
            }
        };
    }

    protected function failingNode(): NodeFetcher
    {
        return new class extends NodeFetcher
        {
            public function __construct() {}

            public function fetch(string $url, array $options = []): string
            {
                throw new \RuntimeException('node failed');
            }

            public function supports(string $url, array $options = []): bool
            {
                return true;
            }
        };
    }

    protected function returningProxy(string $html): ProxyGoFetcher
    {
        return new class($html) extends ProxyGoFetcher
        {
            public bool $called = false;

            public function __construct(private readonly string $content) {}

            public function fetch(string $url, array $options = []): string
            {
                $this->called = true;

                return $this->content;
            }

            public function supports(string $url, array $options = []): bool
            {
                return (bool) ($options['use_proxy'] ?? false);
            }
        };
    }

    protected function neverProxy(): ProxyGoFetcher
    {
        return new class extends ProxyGoFetcher
        {
            public function __construct() {}

            public function fetch(string $url, array $options = []): string
            {
                throw new \RuntimeException('proxy should not be used');
            }

            public function supports(string $url, array $options = []): bool
            {
                return false;
            }
        };
    }
}
