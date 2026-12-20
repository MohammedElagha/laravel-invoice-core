<?php

namespace App\Http\Controllers\Monitor;

use App\Http\Controllers\Controller;
use App\Models\MonitorError;
use App\Models\MonitorRequest;
use App\Services\Redactor;
use App\Services\ServerStats;
use Illuminate\Http\JsonResponse;

class AppMonitorController extends Controller
{
    public function index()
    {
        return view('monitor.app');
    }

    public function data(ServerStats $stats): JsonResponse
    {
        $lastHour = MonitorRequest::where('created_at', '>=', now()->subHour());
        $durations = (clone $lastHour)->orderBy('duration_ms')->pluck('duration_ms')->all();
        $total = count($durations);
        $errors = (clone $lastHour)->where('status', '>=', 500)->count();
        $lastMinute = MonitorRequest::where('created_at', '>=', now()->subMinute())->count();

        $errorRow = fn (MonitorError $e) => [
            'class' => class_basename($e->class),
            'message' => $e->message,
            'location' => $e->location,
            'last_path' => $e->last_path,
            'occurrences' => $e->occurrences,
            'first_seen_at' => $e->first_seen_at->toIso8601String(),
            'last_seen_at' => $e->last_seen_at->toIso8601String(),
        ];

        return response()->json([
            'time' => now()->toIso8601String(),
            'consumption' => [
                'requests_last_minute' => $lastMinute,
                'requests_last_hour' => $total,
                'errors_5xx_last_hour' => $errors,
                'error_rate_percent' => $total ? round($errors / $total * 100, 1) : 0,
                'p50_ms' => $total ? $durations[(int) floor(($total - 1) * 0.50)] : 0,
                'p95_ms' => $total ? $durations[(int) floor(($total - 1) * 0.95)] : 0,
                'avg_memory_kb' => (int) round((clone $lastHour)->avg('memory_kb') ?? 0),
            ],
            'new_errors' => MonitorError::where('first_seen_at', '>=', now()->subDay())
                ->orderByDesc('first_seen_at')->limit(10)->get()->map($errorRow),
            'top_errors' => MonitorError::orderByDesc('occurrences')->limit(10)->get()->map($errorRow),
            'access_log' => MonitorRequest::orderByDesc('id')->limit(100)->get()->map(fn ($r) => [
                'time' => $r->created_at->toIso8601String(),
                'method' => $r->method,
                'path' => $r->path,
                'status' => $r->status,
                'duration_ms' => $r->duration_ms,
                'ip' => $r->ip,
            ]),
            'error_log' => $stats->tail(storage_path('logs/laravel.log'), 50),
        ]);
    }
}
