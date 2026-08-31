<?php

use App\Http\Controllers\Api\ProxyController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('products')->group(function () {
    Route::get('/', [ProductController::class, 'index']);
    Route::get('/{product}', [ProductController::class, 'show'])->whereNumber('product');
    Route::post('/scrape', [ProductController::class, 'scrape'])->middleware('throttle:20,1');
    Route::post('/seed-demo', [ProductController::class, 'seedDemo'])->middleware('throttle:5,1');
});

Route::get('/proxy-health', [ProxyController::class, 'proxyStatus']);
