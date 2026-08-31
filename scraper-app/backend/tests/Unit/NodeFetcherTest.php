<?php

namespace Tests\Unit;

use App\Services\Scraper\Fetchers\NodeFetcher;
use Tests\TestCase;

class NodeFetcherTest extends TestCase
{
    public function test_throws_when_script_is_not_configured(): void
    {
        config(['scraper.node.script_path' => '/nonexistent/script.mjs']);

        $fetcher = new NodeFetcher;

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Node fetcher script not found');

        $fetcher->fetch('https://example.com');
    }

    public function test_supports_always_returns_true(): void
    {
        $this->assertTrue((new NodeFetcher)->supports('https://example.com'));
    }
}
