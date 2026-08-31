<?php

namespace Tests\Unit;

use App\Services\Scraper\Parsers\AmazonPriceExtractor;
use Symfony\Component\DomCrawler\Crawler;
use Tests\TestCase;

class AmazonPriceExtractorTest extends TestCase
{
    public function test_reassembles_split_whole_and_fraction_spans(): void
    {
        $html = <<<'HTML'
        <html>
            <body>
                <div id="corePriceDisplay_desktop_feature_div">
                    <span class="a-price priceToPay">
                        <span class="a-price-symbol">EGP</span>
                        <span class="a-price-whole">399</span>
                        <span class="a-price-decimal">.</span>
                        <span class="a-price-fraction">00</span>
                    </span>
                </div>
            </body>
        </html>
        HTML;

        $price = (new AmazonPriceExtractor)->extractComposedPrice(new Crawler($html));

        $this->assertSame(399.0, $price);
    }

    public function test_skips_strikethrough_list_price_in_favour_of_selling_price(): void
    {
        $html = <<<'HTML'
        <html>
            <body>
                <div id="corePriceDisplay_desktop_feature_div">
                    <span class="a-price a-text-price">
                        <span class="a-price-whole">999</span>
                        <span class="a-price-fraction">00</span>
                    </span>
                    <span class="a-price priceToPay">
                        <span class="a-price-whole">449</span>
                        <span class="a-price-fraction">50</span>
                    </span>
                </div>
            </body>
        </html>
        HTML;

        $price = (new AmazonPriceExtractor)->extractComposedPrice(new Crawler($html));

        $this->assertSame(449.5, $price);
    }

    public function test_returns_zero_when_no_price_markup_present(): void
    {
        $price = (new AmazonPriceExtractor)->extractComposedPrice(new Crawler('<html><body></body></html>'));

        $this->assertSame(0.0, $price);
    }
}
