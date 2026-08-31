<?php

namespace Tests\Unit;

use App\Services\Scraper\Parsers\EmbeddedJsonStateParser;
use Tests\TestCase;

class EmbeddedJsonStateParserTest extends TestCase
{
    protected EmbeddedJsonStateParser $parser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parser = new EmbeddedJsonStateParser;
    }

    public function test_extracts_amazon_display_price(): void
    {
        $this->assertSame(
            1250.0,
            $this->parser->extractPrice('{"displayPrice":"EGP 1,250.00"}')
        );
    }

    public function test_extracts_jumia_store_raw_price(): void
    {
        $html = '<script>window.__STORE__ = {"products": [{"prices": {"rawPrice": "1,199.00"}}]};</script>';

        $this->assertSame(1199.0, $this->parser->extractPrice($html));
    }

    public function test_extracts_generic_egp_price_snippet(): void
    {
        $this->assertSame(
            299.5,
            $this->parser->extractPrice('"price": "EGP 299.50"')
        );
    }

    public function test_returns_zero_when_no_price_found(): void
    {
        $this->assertSame(0.0, $this->parser->extractPrice('<html>no price here</html>'));
    }

    public function test_extracts_currency_codes(): void
    {
        $this->assertSame('EGP', $this->parser->extractCurrency('{"priceCurrency":"EGP"}'));
        $this->assertSame('USD', $this->parser->extractCurrency('{"currencyCode":"USD"}'));
        $this->assertSame('SAR', $this->parser->extractCurrency('{"currency":"SAR"}'));
        $this->assertSame('EGP', $this->parser->extractCurrency('{"displayPrice":"EGP 120.00"}'));
    }

    public function test_returns_null_when_no_currency_found(): void
    {
        $this->assertNull($this->parser->extractCurrency('<html>no currency</html>'));
    }
}
