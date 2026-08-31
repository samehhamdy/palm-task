<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use RuntimeException;

class ScraperConfigServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->validateConfig();
    }

    /**
     * Validate critical configuration values on boot.
     *
     * @throws RuntimeException
     */
    protected function validateConfig(): void
    {
        $this->validateTimeout('scraper.timeouts.http.timeout');
        $this->validateTimeout('scraper.timeouts.http.connect_timeout');
        $this->validateTimeout('scraper.timeouts.proxy.timeout');
        $this->validateTimeout('scraper.timeouts.proxy.connect_timeout');
        $this->validateTimeout('scraper.timeouts.proxy_client.timeout');
        $this->validateTimeout('scraper.timeouts.proxy_client.connect_timeout');
        $this->validatePositiveInt('scraper.parsers.title.min_length');
        $this->validatePositiveInt('scraper.timeouts.node.timeout_ms');
        $this->validatePositiveInt('scraper.timeouts.server.read_timeout');
        $this->validatePositiveInt('scraper.timeouts.server.write_timeout');
        $this->validatePositiveInt('scraper.timeouts.server.idle_timeout');
        $this->validatePositiveInt('scraper.timeouts.server.shutdown_timeout');
        $this->validateCurrencyCode('scraper.currency.default');
        $this->validateNotEmptyArray('scraper.user_agents');
        $this->validateNotEmptyArray('scraper.parsers.embedded_json.price_patterns');
        $this->validateNotEmptyArray('scraper.parsers.amazon_price.container_selectors');
        $this->validateNotEmptyArray('scraper.parsers.currency.iso_codes');
        $this->validateNotEmptyArray('scraper.parsers.json_ld.traversal_keys');
        $this->validateNotEmptyArray('scraper.parsers.open_graph.title_keys');
    }

    /**
     * Validate a config value is a positive float (timeout).
     *
     * @throws RuntimeException
     */
    protected function validateTimeout(string $key): void
    {
        $value = config($key);
        if (! is_numeric($value) || (float) $value <= 0) {
            throw new RuntimeException("Invalid configuration: {$key} must be a positive number, got: " . var_export($value, true));
        }
    }

    /**
     * Validate a config value is a positive integer.
     *
     * @throws RuntimeException
     */
    protected function validatePositiveInt(string $key): void
    {
        $value = config($key);
        if (! is_int($value) || $value <= 0) {
            throw new RuntimeException("Invalid configuration: {$key} must be a positive integer, got: " . var_export($value, true));
        }
    }

    /**
     * Validate a config value is a valid 3-letter currency code.
     *
     * @throws RuntimeException
     */
    protected function validateCurrencyCode(string $key): void
    {
        $value = (string) config($key, '');
        if (strlen($value) !== 3 || ! ctype_upper($value)) {
            throw new RuntimeException("Invalid configuration: {$key} must be a 3-letter uppercase ISO 4217 code, got: {$value}");
        }
    }

    /**
     * Validate a config value is a non-empty array.
     *
     * @throws RuntimeException
     */
    protected function validateNotEmptyArray(string $key): void
    {
        $value = config($key);
        if (! is_array($value) || empty($value)) {
            throw new RuntimeException("Invalid configuration: {$key} must be a non-empty array");
        }
    }
}
