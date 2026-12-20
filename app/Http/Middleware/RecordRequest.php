<?php

namespace App\Http\Middleware;

use App\Models\MonitorRequest;
use App\Services\Redactor;
use Closure;
use Illuminate\Http\Request;
use Throwable;

class RecordRequest
{
    public function handle(Request $request, Closure $next)
    {
        $request->attributes->set('monitor_started', microtime(true));

        return $next($request);
    }

    /**
     * Runs after the response is sent, so it adds no latency.
     */
    public function terminate(Request $request, $response): void
    {
        if ($request->is('monitor', 'monitor/*', 'health')) {
            return;
        }

        try {
            MonitorRequest::create([
                'method' => $request->method(),
                'path' => '/' . ltrim($request->path(), '/'),
                'route_name' => $request->route()?->getName(),
                'status' => $response->getStatusCode(),
                'duration_ms' => (int) round((microtime(true) - $request->attributes->get('monitor_started', microtime(true))) * 1000),
                'memory_kb' => (int) round(memory_get_peak_usage(true) / 1024),
                'ip' => Redactor::ip($request->ip()),
            ]);
        } catch (Throwable $e) {
            // monitoring must never break a request
        }
    }
}
