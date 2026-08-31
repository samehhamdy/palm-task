<?php

namespace Tests\Unit;

use App\DTOs\Proxy;
use App\Services\ProxyClientService;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Tests\TestCase;

class ProxyClientServiceTest extends TestCase
{
    public function test_returns_proxy_from_valid_response(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'success' => true,
                'data' => [
                    'proxy' => ['id' => 'node-7'],
                    'address' => '127.0.0.1:8080',
                ],
            ])),
        ]);

        $service = new ProxyClientService($this->clientWith($mock));

        $proxy = $service->getNextProxy();

        $this->assertInstanceOf(Proxy::class, $proxy);
        $this->assertSame('node-7', $proxy->id);
        $this->assertSame('127.0.0.1:8080', $proxy->address);
    }

    public function test_returns_null_when_payload_has_no_proxy(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['success' => true, 'data' => []])),
        ]);

        $service = new ProxyClientService($this->clientWith($mock));

        $this->assertNull($service->getNextProxy());
    }

    public function test_returns_null_when_service_unreachable(): void
    {
        $mock = new MockHandler([
            new ConnectException('connection refused', new Request('GET', 'http://proxy.test/api/proxy/next')),
        ]);

        $service = new ProxyClientService($this->clientWith($mock));

        $this->assertNull($service->getNextProxy());
    }

    public function test_report_status_skips_empty_proxy_id_without_http_call(): void
    {
        $mock = new MockHandler([]);

        $service = new ProxyClientService($this->clientWith($mock));

        // An actual HTTP call against an empty queue would throw OutOfBoundsException.
        $service->reportStatus('', true, 'ok');

        $this->assertTrue(true);
    }

    protected function clientWith(MockHandler $mock): Client
    {
        return new Client(['handler' => HandlerStack::create($mock)]);
    }
}
