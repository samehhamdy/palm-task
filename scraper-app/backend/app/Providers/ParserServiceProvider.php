<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Scraper\Parsers\GenericCssParser;
use App\Services\Scraper\Parsers\JsonLdParser;
use App\Services\Scraper\Parsers\OpenGraphParser;
use App\Services\Scraper\Parsers\ProductParserInterface;
use App\Services\Scraper\Parsers\UniversalCompositeParser;
use Illuminate\Support\ServiceProvider;

class ParserServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->bind(ProductParserInterface::class, function ($app) {
            return new UniversalCompositeParser(
                $app->make(JsonLdParser::class),
                $app->make(OpenGraphParser::class),
                $app->make(GenericCssParser::class),
            );
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
