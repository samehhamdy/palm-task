<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Scraper Configuration
|--------------------------------------------------------------------------
|
| Single source of truth for the dynamic scraping engine. Domain-specific
| heuristics (tracking parameters, bot-protected hosts, CSS selectors,
| currency hints) live here so the core engine stays generic and configurable.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | URL Normalization
    |--------------------------------------------------------------------------
    */
    'url' => [
        // Query parameters that are stripped from canned tracking links.
        'tracking_params' => [
            'ref',
            'ref_',
            'qid',
            'sr',
            'dib',
            'dib_tag',
            'pd_rd_r',
            'pd_rd_w',
            'pd_rd_wg',
            'content-id',
            'utm_source',
            'utm_medium',
            'utm_campaign',
            'utm_content',
            'utm_term',
            'fbclid',
            'gclid',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP Transport
    |--------------------------------------------------------------------------
    */
    'http' => [
        'timeout' => 25.0,
        'connect_timeout' => 12.0,
        'retries' => 2,
        'backoff_ms' => 300,
        // Set to false only for local testing against self-signed hosts.
        'verify_tls' => env('SCRAPER_TLS_VERIFY', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Node.js Fetch Fallback
    |--------------------------------------------------------------------------
    |
    | Some marketplaces (noon.com, etc.) sit behind Akamai, which silently
    | drops connections from cURL/LibreSSL clients while accepting Node's
    | BoringSSL handshake. These hosts are fetched first via the Node
    | fetcher; for every other host it is used as a last-resort fallback.
    |
    */
    'node' => [
        'binary' => env('NODE_BINARY', 'node'),
        'script_path' => env('NODE_SCRIPT_PATH', base_path('scripts/node-fetch.mjs')),
        'timeout_ms' => (int) env('NODE_FETCH_TIMEOUT_MS', 30000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Go Proxy Microservice
    |--------------------------------------------------------------------------
    */
    'proxy' => [
        'service_url' => env('PROXY_SERVICE_URL', 'http://127.0.0.1:8081'),
        'connect_timeout' => 3.5,
        'timeout' => 8.0,
    ],

    /*
    |--------------------------------------------------------------------------
    | Generic CSS / DOM Parsing
    |--------------------------------------------------------------------------
    |
    | Fallback selectors applied by GenericCssParser when no structured data
    | (JSON-LD) or OpenGraph metadata is present in the page.
    |
    */
    'css' => [
        'ignored_titles' => [
            'product gallery',
            'image gallery',
            'customer reviews',
            'overview',
            'description',
            'technical details',
            'amazon.com',
            'amazon.eg',
        ],

        'selectors' => [
            'title' => [
                '#productTitle',                         // Amazon primary title
                'span#productTitle',                     // Amazon span
                '#title_feature_div h1',                 // Amazon title div
                'h1#title',                              // Amazon H1 title
                'h1.-fs20',                              // Jumia
                'h1.product-title',                      // Generic eCommerce
                'h1.product-name',                       // Generic eCommerce
                'h1.page-title',                         // Magento / Shopify
                '.product_main h1',                      // Books to Scrape sandbox
                'h1 span',                               // Noon: <h1><span>Title</span></h1>
                'meta[property="og:title"]',             // OpenGraph
                'meta[name="twitter:title"]',            // Twitter card
                'div.product-main h1',                   // Generic
                'h1',                                    // Fallback H1
            ],

            'price' => [
                '#corePriceDisplay_desktop_feature_div .priceToPay .a-offscreen', // Amazon selected offer
                '#corePriceDisplay_desktop_feature_div .a-price:not(.a-text-price) .a-offscreen',
                '#corePrice_feature_div .a-price:not(.a-text-price) .a-offscreen',
                '#apex_desktop .a-price:not(.a-text-price) .a-offscreen',
                '.priceToPay .a-offscreen',              // Amazon selected offer fallback
                '#price_inside_buybox',                  // Amazon buy box
                '#newBuyBoxPrice',                       // Amazon alternate buy box
                '#priceblock_ourprice',                  // Amazon alternate
                '#priceblock_dealprice',                 // Amazon deal
                '#priceblock_saleprice',                 // Amazon sale
                '#tp_price_block_total_price_ww .a-offscreen',
                '[data-a-color="price"] .a-offscreen',
                '.a-price:not(.a-text-price) .a-offscreen', // Amazon main price fallback
                'span.-b.-ltr.-tal.-fs24',               // Jumia price
                'span.-b.-fs24',                         // Jumia price class
                'span.prc',                              // Jumia alternate
                'div.prc',                               // Jumia card
                '.product_main .price_color',            // Books to scrape
                '.product-price',                        // Generic
                '.price',                                // Generic
                'span[data-price]',                      // Data attribute
                'meta[itemprop="price"]',
                'meta[property="product:price:amount"]', // Meta product price
                'meta[property="og:price:amount"]',
            ],

            'currency' => [
                '#corePriceDisplay_desktop_feature_div .priceToPay .a-price-symbol',
                '#corePriceDisplay_desktop_feature_div .a-price:not(.a-text-price) .a-price-symbol',
                '#corePrice_feature_div .a-price:not(.a-text-price) .a-price-symbol',
                '#apex_desktop .a-price:not(.a-text-price) .a-price-symbol',
                '.priceToPay .a-price-symbol',
                '[data-a-color="price"] .a-price-symbol',
                'meta[itemprop="priceCurrency"]',
                'meta[property="product:price:currency"]',
                'meta[property="og:price:currency"]',
                '#price_inside_buybox',
                '#newBuyBoxPrice',
                '#priceblock_ourprice',
                '#priceblock_dealprice',
                '#priceblock_saleprice',
                '.product_main .price_color',
                'span.-b.-ltr.-tal.-fs24',
                'span.-b.-fs24',
                'span.prc',
                'div.prc',
                '.product-price',
                '.price',
            ],

            'image' => [
                '#landingImage',                         // Amazon primary
                '#imgBlkFront',                          // Amazon books
                '#main-image',                           // Amazon alternate
                '#ebooks-img-canvas img',                // Amazon kindle/ebooks
                'img.product-image',                     // Generic
                '#item-image',                           // Generic
                '.item.active img',                      // Books to scrape
                'div.gallery img',                       // Generic
                'meta[property="og:image"]',             // OpenGraph
                'meta[name="twitter:image"]',            // Twitter
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Currency Hints
    |--------------------------------------------------------------------------
    |
    | Host-suffix => ISO 4217 fallback mapping used when a page carries no
    | explicit currency marker.
    |
    */
    'currency' => [
        // Fallback applied when neither the page nor the host map yields a code.
        'default' => env('SCRAPER_CURRENCY_DEFAULT', 'EGP'),

        'host_map' => [
            'amazon.eg' => 'EGP',
            'jumia.com.eg' => 'EGP',
            'amazon.ae' => 'AED',
            'amazon.sa' => 'SAR',
            'amazon.co.uk' => 'GBP',
            'books.toscrape.com' => 'GBP',
            'amazon.de' => 'EUR',
            'amazon.fr' => 'EUR',
            'amazon.it' => 'EUR',
            'amazon.es' => 'EUR',
            'amazon.nl' => 'EUR',
            'amazon.com' => 'USD',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Demo Seed URLs
    |--------------------------------------------------------------------------
    |
    | Product URLs scraped by POST /api/products/seed-demo (and any future
    | `products:seed` artisan command).
    |
    */
    'demo_urls' => [
        'https://books.toscrape.com/catalogue/a-light-in-the-attic_1000/index.html',
        'https://books.toscrape.com/catalogue/tipping-the-velvet_999/index.html',
        'https://books.toscrape.com/catalogue/soumission_998/index.html',
        'https://books.toscrape.com/catalogue/sharp-objects_997/index.html',
        'https://books.toscrape.com/catalogue/sapiens-a-brief-history-of-humankind_996/index.html',
        'https://books.toscrape.com/catalogue/the-requiem-red_995/index.html',
    ],

    /*
    |--------------------------------------------------------------------------
    | Parser Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for all parser classes. Each parser reads its patterns,
    | selectors, and keys from this section instead of hardcoding them.
    |
    */
    'parsers' => [
        // Embedded JSON State Parser (Amazon, Jumia inline JSON blobs)
        'embedded_json' => [
            'price_patterns' => [
                '/"displayPrice"\s*:\s*"([^"]+)"/i',
                '/"displayString"\s*:\s*"([^"]+)"/i',
                '/"priceAmount"\s*:\s*([0-9]+(?:\.[0-9]+)?)/i',
                '/"landingPrice"\s*:\s*\{[^{}]*"amount"\s*:\s*([0-9]+(?:\.[0-9]+)?)/i',
                '/"buyingPrice"\s*:\s*\{[^{}]*"amount"\s*:\s*([0-9]+(?:\.[0-9]+)?)/i',
            ],
            'store_blob_pattern' => '/window\.__STORE__\s*=\s*(\{.*?});/s',
            'store_product_path' => 'products.0.prices.rawPrice',
            'raw_price_pattern' => '/"rawPrice"\s*:\s*"([0-9,]+(?:\.[0-9]{1,2})?)"/i',
            'currency_patterns' => [
                '/"priceCurrency"\s*:\s*"([^"]+)"/i',
                '/"currencyCode"\s*:\s*"([^"]+)"/i',
                '/"currency"\s*:\s*"([^"]+)"/i',
                '/"displayPrice"\s*:\s*"([^"]+)"/i',
                '/"displayString"\s*:\s*"([^"]+)"/i',
            ],
        ],

        // Amazon Price Extractor (CSS selectors for Amazon split prices)
        'amazon_price' => [
            'container_selectors' => [
                '#corePriceDisplay_desktop_feature_div .priceToPay',
                '#corePriceDisplay_desktop_feature_div .a-price',
                '#corePrice_feature_div .a-price',
                '#apex_desktop .a-price',
                '.priceToPay',
                '[data-a-color="price"]',
                '.a-price',
            ],
        ],

        // Currency parsing configuration
        'currency' => [
            'iso_codes' => ['AED', 'AUD', 'BHD', 'CAD', 'CHF', 'CNY', 'EGP', 'EUR', 'GBP', 'INR', 'JOD', 'KWD', 'OMR', 'QAR', 'SAR', 'TRY', 'USD'],
            'symbol_map' => [
                '£' => 'GBP',
                '€' => 'EUR',
                '$' => 'USD',
                'ج.م' => 'EGP',
                'جنيه' => 'EGP',
                'د.إ' => 'AED',
                'ر.س' => 'SAR',
            ],
        ],

        // JSON-LD Parser (Schema.org structured data)
        'json_ld' => [
            'traversal_keys' => ['@graph', 'mainEntity', 'itemListElement', 'hasPart'],
            'offer_price_fields' => ['price', 'lowPrice', 'highPrice'],
            'offer_nested_keys' => ['offers', 'itemOffered'],
            'image_properties' => ['contentUrl', 'thumbnailUrl', 'url'],
        ],

        // OpenGraph Parser (OG and Twitter Card meta tags)
        'open_graph' => [
            'title_keys' => ['og:title', 'twitter:title'],
            'price_keys' => ['product:price:amount', 'og:price:amount'],
            'currency_keys' => ['product:price:currency', 'og:price:currency'],
            'image_keys' => ['og:image:secure_url', 'og:image', 'twitter:image'],
        ],

        // Title validation
        'title' => [
            'min_length' => (int) env('SCRAPER_TITLE_MIN_LENGTH', 3),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Browser Headers Configuration
    |--------------------------------------------------------------------------
    |
    | Realistic browser headers for HTTP requests. These rotate with user
    | agents to mimic real browser traffic.
    |
    */
    'browser' => [
        'sec_ch_ua' => env('SCRAPER_SEC_CH_UA', '"Chromium";v="124", "Google Chrome";v="124", "Not-A.Brand";v="99"'),
        'sec_ch_ua_mobile' => env('SCRAPER_SEC_CH_UA_MOBILE', '?0'),
        'sec_ch_ua_platform' => env('SCRAPER_SEC_CH_UA_PLATFORM', '"macOS"'),
        'accept_language' => env('SCRAPER_ACCEPT_LANGUAGE', 'en-US,en;q=0.9,ar;q=0.8'),
    ],

    /*
    |--------------------------------------------------------------------------
    | User Agents
    |--------------------------------------------------------------------------
    |
    | Pool of modern desktop and mobile User-Agent strings for rotation.
    | Update these regularly to match current browser versions.
    |
    */
    'user_agents' => [
        // Chrome on macOS
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_4_1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/123.0.0.0 Safari/537.36',
        // Chrome on Windows
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/123.0.0.0 Safari/537.36',
        // Firefox on macOS & Windows
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:125.0) Gecko/20100101 Firefox/125.0',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:125.0) Gecko/20100101 Firefox/125.0',
        // Safari on macOS
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_4_1) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4.1 Safari/605.1.15',
        // Edge on Windows
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36 Edg/124.0.0.0',
        // Mobile Safari (iPhone)
        'Mozilla/5.0 (iPhone; CPU iPhone OS 17_4_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4.1 Mobile/15E148 Safari/604.1',
        // Mobile Chrome (Android)
        'Mozilla/5.0 (Linux; Android 14; SM-S928B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.6367.113 Mobile Safari/537.36',
    ],

    /*
    |--------------------------------------------------------------------------
    | Timeouts Configuration
    |--------------------------------------------------------------------------
    |
    | Centralized timeout settings for all HTTP clients and servers.
    |
    */
    'timeouts' => [
        'http' => [
            'timeout' => (float) env('SCRAPER_HTTP_TIMEOUT', 25.0),
            'connect_timeout' => (float) env('SCRAPER_HTTP_CONNECT_TIMEOUT', 12.0),
        ],
        'proxy' => [
            'timeout' => (float) env('SCRAPER_PROXY_TIMEOUT', 8.0),
            'connect_timeout' => (float) env('SCRAPER_PROXY_CONNECT_TIMEOUT', 3.5),
        ],
        'proxy_client' => [
            'timeout' => (float) env('SCRAPER_PROXY_CLIENT_TIMEOUT', 3.0),
            'connect_timeout' => (float) env('SCRAPER_PROXY_CLIENT_CONNECT_TIMEOUT', 2.0),
        ],
        'node' => [
            'timeout_ms' => (int) env('SCRAPER_NODE_TIMEOUT_MS', 30000),
        ],
        'server' => [
            'read_timeout' => (int) env('SCRAPER_SERVER_READ_TIMEOUT', 10),
            'write_timeout' => (int) env('SCRAPER_SERVER_WRITE_TIMEOUT', 10),
            'idle_timeout' => (int) env('SCRAPER_SERVER_IDLE_TIMEOUT', 120),
            'shutdown_timeout' => (int) env('SCRAPER_SERVER_SHUTDOWN_TIMEOUT', 5),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Proxy Service Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the Go proxy microservice.
    |
    */
    'proxy_service' => [
        'default_port' => env('PROXY_SERVICE_PORT', '8081'),
        'max_failures' => (int) env('PROXY_SERVICE_MAX_FAILURES', 3),
        'max_request_body_bytes' => (int) env('PROXY_SERVICE_MAX_REQUEST_BODY_BYTES', 1048576),
        'cors' => [
            'allow_origin' => env('PROXY_SERVICE_CORS_ALLOW_ORIGIN', '*'),
            'allow_methods' => env('PROXY_SERVICE_CORS_ALLOW_METHODS', 'GET, POST, OPTIONS'),
            'allow_headers' => env('PROXY_SERVICE_CORS_ALLOW_HEADERS', 'Content-Type, Authorization'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Validation Configuration
    |--------------------------------------------------------------------------
    |
    | Validation rules for incoming requests.
    |
    */
    'validation' => [
        'url_max_length' => (int) env('SCRAPER_URL_MAX_LENGTH', 2048),
    ],

    /*
    |--------------------------------------------------------------------------
    | Frontend Configuration
    |--------------------------------------------------------------------------
    |
    | Settings for the Next.js frontend dashboard.
    |
    */
    'frontend' => [
        'refresh_interval_seconds' => (int) env('NEXT_PUBLIC_REFRESH_INTERVAL', 30),
        'proxy_health_refresh_interval_seconds' => (int) env('NEXT_PUBLIC_PROXY_HEALTH_REFRESH', 15),
        'default_currency' => env('NEXT_PUBLIC_DEFAULT_CURRENCY', 'EGP'),
    ],

];
