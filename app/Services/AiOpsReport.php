<?php

namespace App\Services;

use App\Models\MonitorError;
use App\Models\MonitorRequest;

/**
 * Rule-based AIOps report built from the monitoring data: log analysis,
 * incident investigation and root cause analysis. Runs locally, nothing is sent out.
 */
class AiOpsReport
{
    public function __construct(protected ServerStats $stats)
    {
    }

    public function build(): array
    {
        $server = $this->stats->snapshot();
        $hour = MonitorRequest::where('created_at', '>=', now()->subHour())
            ->limit(20000)->get(['route_name', 'path', 'status', 'duration_ms', 'ip', 'created_at']);

        $incidents = $this->incidents($hour, $server);

        return [
            'time' => now()->toIso8601String(),
            'summary' => $this->summary($incidents, $hour->count()),
            'logs' => $this->logAnalysis($hour, $server),
            'incidents' => $incidents,
        ];
    }

    protected function summary(array $incidents, int $requests): string
    {
        $levels = array_count_values(array_column($incidents, 'severity'));
        if (! $incidents) {
            return "System looks healthy: {$requests} requests in the last hour and no anomalies detected.";
        }

        return count($incidents).' incident(s) detected ('.($levels['critical'] ?? 0).' critical, '
            .($levels['warning'] ?? 0).' warning, '.($levels['info'] ?? 0)." info) over {$requests} requests in the last hour.";
    }

    /** AI Logs Analysis: recurring log patterns and per-route request behaviour. */
    protected function logAnalysis($hour, array $server): array
    {
        $patterns = [];
        $sources = ['laravel.log' => $this->stats->tail(storage_path('logs/laravel.log'), 200)]
            + ['nginx error' => $server['logs']['nginx_error'], 'php-fpm error' => $server['logs']['php_fpm_error']];
        foreach ($sources as $source => $lines) {
            foreach ($lines as $line) {
                $key = $source.'|'.$this->normalize($line);
                $patterns[$key] ??= ['source' => $source, 'pattern' => mb_substr($this->normalize($line), 0, 200), 'count' => 0, 'sample' => mb_substr($line, 0, 300)];
                $patterns[$key]['count']++;
            }
        }
        usort($patterns, fn ($a, $b) => $b['count'] <=> $a['count']);

        $routes = $hour->groupBy(fn ($r) => $r->route_name ?: $r->path)->map(function ($rows, $name) {
            $d = $rows->pluck('duration_ms')->sort()->values();

            return [
                'route' => $name,
                'requests' => $rows->count(),
                'errors_5xx' => $rows->where('status', '>=', 500)->count(),
                'errors_4xx' => $rows->whereBetween('status', [400, 499])->count(),
                'avg_ms' => (int) round($d->avg()),
                'p95_ms' => $d[(int) floor(($d->count() - 1) * 0.95)],
            ];
        })->sortByDesc('requests')->values()->take(10)->all();

        return [
            'status_classes' => $hour->groupBy(fn ($r) => intdiv($r->status, 100).'xx')->map->count()->sortKeys()->all(),
            'patterns' => array_slice($patterns, 0, 8),
            'routes' => $routes,
        ];
    }

    /** AI Incident Investigation + Root Cause Analysis. */
    protected function incidents($hour, array $server): array
    {
        $incidents = [];
        $recent = $hour->where('created_at', '>=', now()->subMinutes(15));
        $c = $server['consumption'];
        $loadHigh = $c['load'][0] > $c['cpu_cores'];
        $memHigh = $c['memory']['percent'] >= 90;

        // 1. 5xx spike in the last 15 minutes
        $fails = $recent->where('status', '>=', 500);
        if ($fails->count() >= 3 && $fails->count() / max(1, $recent->count()) >= 0.05) {
            $rate = round($fails->count() / $recent->count() * 100, 1);
            $topPath = $fails->groupBy(fn ($r) => $r->route_name ?: $r->path)->map->count()->sortDesc();
            $err = MonitorError::where('last_seen_at', '>=', now()->subMinutes(15))->orderByDesc('last_seen_at')->first();
            $causes = [];
            if ($err) {
                $isNew = $err->first_seen_at >= now()->subDay();
                $causes[] = [
                    'cause' => class_basename($err->class)." at {$err->location}: ".mb_substr((string) $err->message, 0, 160),
                    'confidence' => $isNew ? 'high' : 'medium',
                    'why' => $isNew ? 'Error first appeared in the last 24h, which points to a recent deploy or data change.' : 'Known recurring error that was seen again in this window.',
                    'action' => 'Fix the exception at the location above; if it started after a deploy, consider rolling back.',
                ];
            }
            if ($server['consumption']['processes']['php-fpm'] === 0) {
                $causes[] = ['cause' => 'php-fpm is not running', 'confidence' => 'high', 'why' => 'No php-fpm process found while 5xx responses are being served.', 'action' => 'Restart php-fpm and read its error log for the crash reason.'];
            }
            $incidents[] = $this->incident($rate >= 20 ? 'critical' : 'warning', "5xx error spike: {$rate}% of requests in the last 15 min",
                ["{$fails->count()} of {$recent->count()} requests failed", 'Most affected: '.$topPath->keys()->first().' ('.$topPath->first().')'],
                $fails->min('created_at'), $causes ?: [['cause' => 'Unknown: no matching recorded exception', 'confidence' => 'low', 'why' => 'Errors came from outside the app exception handler (web server or upstream).', 'action' => 'Check nginx and php-fpm error logs on the server page.']]);
        }

        // 2. Latency regression: p95 now vs the previous baseline
        $p95 = fn ($rows) => $rows->count() ? $rows->pluck('duration_ms')->sort()->values()[(int) floor(($rows->count() - 1) * 0.95)] : 0;
        $now = $p95($recent);
        $base = $p95($hour->where('created_at', '<', now()->subMinutes(15)));
        if ($recent->count() >= 5 && $now > 500 && $now > max(1, $base) * 2) {
            $slow = $recent->groupBy(fn ($r) => $r->route_name ?: $r->path)->map(fn ($g) => (int) $g->avg('duration_ms'))->sortDesc();
            $causes = [];
            if ($loadHigh) {
                $causes[] = ['cause' => 'CPU saturation', 'confidence' => 'high', 'why' => "Load {$c['load'][0]} exceeds {$c['cpu_cores']} core(s).", 'action' => 'Find the busy processes, add capacity or reduce traffic/heavy jobs.'];
            }
            if ($memHigh) {
                $causes[] = ['cause' => 'Memory pressure (swapping)', 'confidence' => 'medium', 'why' => "Memory {$c['memory']['percent']}% used.", 'action' => 'Lower php-fpm pm.max_children or add memory.'];
            }
            $causes[] = ['cause' => 'Slow code or query on '.$slow->keys()->first(), 'confidence' => $loadHigh || $memHigh ? 'low' : 'medium', 'why' => 'Server resources look fine, so the slowness is likely in the route itself.', 'action' => 'Profile that route (N+1 queries, missing index, external call).'];
            $incidents[] = $this->incident('warning', "Latency regression: p95 {$now} ms vs {$base} ms baseline",
                ["Slowest route (avg): {$slow->keys()->first()} {$slow->first()} ms"], $recent->min('created_at'), $causes);
        }

        // 3. Brand-new exception types (last 24h)
        foreach (MonitorError::where('first_seen_at', '>=', now()->subDay())->orderByDesc('first_seen_at')->limit(5)->get() as $e) {
            $incidents[] = $this->incident('warning', 'New error: '.class_basename($e->class),
                [mb_substr((string) $e->message, 0, 200), "{$e->occurrences} occurrence(s), last on ".($e->last_path ?: '-')], $e->first_seen_at,
                [['cause' => "Unhandled exception at {$e->location}", 'confidence' => 'medium', 'why' => 'First seen in the last 24h, so it is likely tied to a recent change.', 'action' => 'Reproduce on '.($e->last_path ?: 'the affected route').' and fix or handle the exception.']]);
        }

        // 4. Server resource issues (reuse the server monitor rules)
        $map = [
            'Disk' => ['Disk filling up', 'Rotate or prune storage/logs and /var/log; check for runaway log growth.'],
            'Memory' => ['Memory exhaustion', 'Check php-fpm worker count and memory leaks; an OOM kill would stop services.'],
            'Load' => ['CPU overload', 'Check top processes and recent traffic; scale up or throttle.'],
            'nginx' => ['nginx is down', 'Start nginx; read its error log for the crash cause.'],
            'php-fpm' => ['php-fpm is down', 'Start php-fpm; read its error log for the crash cause.'],
        ];
        foreach ($server['issues'] as $i) {
            foreach ($map as $prefix => [$cause, $action]) {
                if ($i['level'] !== 'info' && str_starts_with($i['message'], $prefix)) {
                    $incidents[] = $this->incident($i['level'], $i['message'], ['Detected by server monitor'], null,
                        [['cause' => $cause, 'confidence' => 'high', 'why' => $i['message'], 'action' => $action]]);
                }
            }
        }

        $order = ['critical' => 0, 'warning' => 1, 'info' => 2];
        usort($incidents, fn ($a, $b) => $order[$a['severity']] <=> $order[$b['severity']]);

        return $incidents;
    }

    protected function incident(string $severity, string $title, array $evidence, $since, array $causes): array
    {
        return ['severity' => $severity, 'title' => $title, 'evidence' => $evidence,
            'since' => $since ? $since->toIso8601String() : null, 'causes' => $causes];
    }

    /** Collapse variable parts so repeated log lines group into one pattern. */
    protected function normalize(string $line): string
    {
        $line = preg_replace('/\d{4}-\d\d-\d\d[ T][\d:.+\-Z]+|\d{4}\/\d\d\/\d\d \d\d:\d\d:\d\d/', '', $line);
        $line = preg_replace('/\b[0-9a-f]{8,}\b|\b\d+(\.\d+)*\b/i', '#', $line);

        return trim(preg_replace('/\s+/', ' ', $line));
    }
}
