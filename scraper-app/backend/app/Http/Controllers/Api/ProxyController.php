<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ProxyClientService;
use Illuminate\Http\JsonResponse;

class ProxyController extends Controller
{
    public function __construct(
        protected ProxyClientService $proxyClient,
    ) {}

    /**
     * Check the status of the Go proxy microservice.
     */
    public function proxyStatus(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'proxy_microservice' => $this->proxyClient->getHealth(),
        ]);
    }
}
