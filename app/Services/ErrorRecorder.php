<?php

namespace App\Services;

use App\Models\MonitorError;
use Illuminate\Support\Facades\Request;
use Throwable;

class ErrorRecorder
{
    public static function record(Throwable $e): void
    {
        try {
            $location = str_replace(base_path() . '/', '', $e->getFile()) . ':' . $e->getLine();
            $fingerprint = sha1(get_class($e) . '|' . $location);

            $path = app()->runningInConsole() ? null : '/' . ltrim(Request::path(), '/');

            $updated = MonitorError::where('fingerprint', $fingerprint)->update([
                'occurrences' => \DB::raw('occurrences + 1'),
                'last_seen_at' => now(),
                'last_path' => $path,
            ]);

            if (! $updated) {
                MonitorError::create([
                    'fingerprint' => $fingerprint,
                    'class' => get_class($e),
                    'message' => mb_substr(Redactor::text($e->getMessage()), 0, 500),
                    'location' => $location,
                    'last_path' => $path,
                    'occurrences' => 1,
                    'first_seen_at' => now(),
                    'last_seen_at' => now(),
                ]);
            }
        } catch (Throwable $ignored) {
            // monitoring must never break error reporting
        }
    }
}
