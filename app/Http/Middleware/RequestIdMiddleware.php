<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class RequestIdMiddleware
{
    /**
     * Attach a request ID to every request for distributed tracing and log correlation.
     * This helps in debugging by allowing us to trace all logs for a specific request.
     */
    public function handle(Request $request, Closure $next)
    {
        $requestId = $request->header('X-Request-Id') ?? (string) Str::uuid();

        // Add to log context so every log entry during this request includes it
        Log::withContext(['request_id' => $requestId]);

        $request->attributes->set('request_id', $requestId);

        $response = $next($request);

        // Return request ID in response header for client-side tracing
        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }
}
