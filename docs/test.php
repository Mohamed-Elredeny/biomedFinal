<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelemetryMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        // ----------------------------------------------------------
        // 1) Resolve or generate correlation ID
        // ----------------------------------------------------------
        $requestId = $request->header('X-Request-Id');

        if (empty($requestId)) {
            $requestId = (string) Str::uuid();
        }

        $request->attributes->set('request_id', $requestId);

        // ----------------------------------------------------------
        // 2) Record request start time (high precision)
        // ----------------------------------------------------------
        $start = microtime(true);

        try {
            // ------------------------------------------------------
            // 3) Process the request
            // ------------------------------------------------------
            $response = $next($request);

            // ------------------------------------------------------
            // 4) Calculate latency in milliseconds
            // ------------------------------------------------------
            $elapsedMs = (int) round((microtime(true) - $start) * 1000);

            // ------------------------------------------------------
            // 5) Structured JSON logging (success case)
            // ------------------------------------------------------
            Log::channel('aiops')->info('request_completed', [
                'timestamp'        => now()->toIso8601String(),
                'request_id'       => $requestId,
                'method'           => $request->method(),
                'path'             => $request->path(),
                'status_code'      => $response->getStatusCode(),
                'response_time_ms' => $elapsedMs,
                'error_category'   => null,
                'error_message'    => null,
                'service'          => 'aiops-service',
                'env'              => config('app.env'),
            ]);

            // ------------------------------------------------------
            // 6) Attach correlation ID to response headers
            // ------------------------------------------------------
            $response->headers->set('X-Request-Id', $requestId);

            return $response;

        } catch (Throwable $e) {

            // ------------------------------------------------------
            // 7) Calculate latency even if an exception occurs
            // ------------------------------------------------------
            $elapsedMs = (int) round((microtime(true) - $start) * 1000);

            // ------------------------------------------------------
            // 8) Log structured error with latency
            // ------------------------------------------------------
            Log::channel('aiops')->error('request_failed', [
                'timestamp'        => now()->toIso8601String(),
                'request_id'       => $requestId,
                'method'           => $request->method(),
                'path'             => $request->path(),
                'status_code'      => 500,
                'response_time_ms' => $elapsedMs,
                'error_category'   => 'SYSTEM_ERROR',
                'error_message'    => $e->getMessage(),
                'service'          => 'aiops-service',
                'env'              => config('app.env'),
            ]);

            throw $e;
        }
    }
}
