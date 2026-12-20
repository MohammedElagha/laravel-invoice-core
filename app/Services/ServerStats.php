<?php

namespace App\Services;

class ServerStats
{
    public const LOGS = [
        'nginx_access' => '/var/log/nginx/access.log',
        'nginx_error' => '/var/log/nginx/error.log',
        'php_fpm_error' => '/var/log/php-fpm/error.log',
    ];

    public function snapshot(): array
    {
        $consumption = $this->consumption();
        $logs = [];
        foreach (self::LOGS as $key => $path) {
            $logs[$key] = $this->tail($path, 50);
        }

        return [
            'time' => now()->toIso8601String(),
            'consumption' => $consumption,
            'issues' => $this->issues($consumption, $logs),
            'logs' => $logs,
        ];
    }

    public function consumption(): array
    {
        $load = is_readable('/proc/loadavg') ? array_map('floatval', array_slice(explode(' ', trim(file_get_contents('/proc/loadavg'))), 0, 3)) : [0, 0, 0];

        $mem = ['total' => 0, 'available' => 0];
        if (is_readable('/proc/meminfo')) {
            foreach (file('/proc/meminfo') as $line) {
                if (preg_match('/^(MemTotal|MemAvailable):\s+(\d+)/', $line, $m)) {
                    $mem[$m[1] === 'MemTotal' ? 'total' : 'available'] = (int) $m[2] * 1024;
                }
            }
        }

        $diskTotal = @disk_total_space('/') ?: 0;
        $diskFree = @disk_free_space('/') ?: 0;
        $uptime = is_readable('/proc/uptime') ? (int) explode(' ', file_get_contents('/proc/uptime'))[0] : 0;

        return [
            'cpu_cores' => $this->cores(),
            'load' => $load,
            'memory' => [
                'total' => $mem['total'],
                'used' => max(0, $mem['total'] - $mem['available']),
                'percent' => $mem['total'] ? round(($mem['total'] - $mem['available']) / $mem['total'] * 100, 1) : 0,
            ],
            'disk' => [
                'total' => $diskTotal,
                'used' => $diskTotal - $diskFree,
                'percent' => $diskTotal ? round(($diskTotal - $diskFree) / $diskTotal * 100, 1) : 0,
            ],
            'uptime_seconds' => $uptime,
            'processes' => $this->processCounts(),
        ];
    }

    protected function cores(): int
    {
        if (! is_readable('/proc/cpuinfo')) {
            return 1;
        }

        return max(1, preg_match_all('/^processor\s*:/m', file_get_contents('/proc/cpuinfo')));
    }

    protected function processCounts(): array
    {
        $counts = ['nginx' => 0, 'php-fpm' => 0];
        foreach (@glob('/proc/[0-9]*/comm') ?: [] as $file) {
            $name = trim((string) @file_get_contents($file));
            if ($name === 'nginx') {
                $counts['nginx']++;
            } elseif (str_starts_with($name, 'php-fpm')) {
                $counts['php-fpm']++;
            }
        }

        return $counts;
    }

    /**
     * Last $lines lines of a file, read from the end. Redacted; empty when unreadable.
     */
    public function tail(string $path, int $lines = 50): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            return [];
        }

        $fh = @fopen($path, 'rb');
        if (! $fh) {
            return [];
        }

        $size = (int) filesize($path);
        if ($size === 0) {
            fclose($fh);

            return [];
        }

        $read = min($size, 65536);
        fseek($fh, $size - $read);
        $chunk = (string) fread($fh, $read);
        fclose($fh);

        $all = preg_split('/\R/', rtrim($chunk));
        if ($read < $size) {
            array_shift($all); // first line may be cut
        }

        return array_map(fn ($l) => Redactor::text($l), array_slice($all, -$lines));
    }

    public function issues(array $c, array $logs): array
    {
        $issues = [];
        $add = function (string $level, string $message) use (&$issues) {
            $issues[] = ['level' => $level, 'message' => $message];
        };

        if ($c['disk']['percent'] >= 95) {
            $add('critical', "Disk {$c['disk']['percent']}% full");
        } elseif ($c['disk']['percent'] >= 85) {
            $add('warning', "Disk {$c['disk']['percent']}% full");
        }

        if ($c['memory']['percent'] >= 95) {
            $add('critical', "Memory {$c['memory']['percent']}% used");
        } elseif ($c['memory']['percent'] >= 90) {
            $add('warning', "Memory {$c['memory']['percent']}% used");
        }

        if ($c['load'][0] > $c['cpu_cores'] * 2) {
            $add('critical', "Load {$c['load'][0]} on {$c['cpu_cores']} core(s)");
        } elseif ($c['load'][0] > $c['cpu_cores']) {
            $add('warning', "Load {$c['load'][0]} on {$c['cpu_cores']} core(s)");
        }

        foreach (['nginx', 'php-fpm'] as $svc) {
            if ($c['processes'][$svc] === 0) {
                $add('critical', "{$svc} process not found");
            }
        }

        $errors5xx = count(array_filter($logs['nginx_access'], fn ($l) => preg_match('/" 5\d\d /', $l)));
        if ($errors5xx > 0) {
            $add('warning', "{$errors5xx} HTTP 5xx in the last 50 nginx access lines");
        }

        if (count($logs['nginx_error']) > 0) {
            $add('info', count($logs['nginx_error']) . ' recent nginx error log line(s)');
        }
        if (count($logs['php_fpm_error']) > 0) {
            $add('info', count($logs['php_fpm_error']) . ' recent php-fpm error log line(s)');
        }

        return $issues;
    }
}
