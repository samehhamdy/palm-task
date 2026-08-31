<?php

use App\Exceptions\ScraperException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ScraperException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Scraping failed. '.$e->getMessage(),
                ], 500);
            }
        });

        // Laravel converts ModelNotFoundException into NotFoundHttpException
        // before custom render callbacks run, so we inspect the previous
        // exception to tailor the payload.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return;
            }

            $message = $e->getPrevious() instanceof ModelNotFoundException
                ? 'Product not found'
                : 'Endpoint not found';

            return response()->json([
                'success' => false,
                'message' => $message,
            ], 404);
        });
    })->create();
