<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\Proxy;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;
use JsonException;

class ProxyClientService
{
    protected Client $httpClient;

    public function __construct(?Client $httpClient = null)
    {
        $this->httpClient = $httpClient ?? new Client([
            'base_uri' => rtrim((string) config('scraper.proxy.service_url', ''), '/'),
            'timeout' => (float) config('scraper.timeouts.proxy_client.timeout', 3.0),
            'connect_timeout' => (float) config('scraper.timeouts.proxy_client.connect_timeout', 2.0),
        ]);
    }

    /**
     * Request the next rotated proxy from the Go microservice.
     */
    public function getNextProxy(): ?Proxy
    {
        try {
            $response = $this->httpClient->get('/api/proxy/next');

            if ($response->getStatusCode() !== 200) {
                return null;
            }

            $data = json_decode($response->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);

            if (empty($data['success']) || ! is_array($data['data'] ?? null)) {
                return null;
            }

            $payload = $data['data'];
            $id = $payload['proxy']['id'] ?? null;
            $address = $payload['address'] ?? null;

            if (empty($id) || empty($address)) {
                return null;
            }

            return new Proxy((string) $id, (string) $address);
        } catch (GuzzleException|JsonException $e) {
            Log::warning('Proxy microservice unavailable or returned malformed data: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Report proxy success or failure to the Go microservice.
     */
    public function reportStatus(string $proxyId, bool $success, string $message = ''): void
    {
        if ($proxyId === '') {
            return;
        }

        try {
            $this->httpClient->post('/api/proxy/report', [
                'json' => [
                    'id' => $proxyId,
                    'success' => $success,
                    'message' => $message,
                ],
            ]);
        } catch (GuzzleException $e) {
            Log::debug('Failed to report proxy status: '.$e->getMessage());
        }
    }

    /**
     * Get health status from the Go microservice.
     *
     * @return array<string, mixed>
     */
    public function getHealth(): array
    {
        try {
            $response = $this->httpClient->get('/api/health');

            if ($response->getStatusCode() === 200) {
                return json_decode($response->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR) ?: [];
            }
        } catch (GuzzleException $e) {
            return [
                'status' => 'unreachable',
                'error' => $e->getMessage(),
            ];
        } catch (JsonException $e) {
            return [
                'status' => 'json_error',
                'error' => $e->getMessage(),
            ];
        }

        return ['status' => 'unknown'];
    }
}
