<?php

namespace App\Services;

/**
 * Strips sensitive data from text shown on the public monitoring pages.
 */
class Redactor
{
    public static function text(?string $text): string
    {
        $text = (string) $text;

        // e-mail addresses
        $text = preg_replace('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', '[email]', $text);
        // query strings in URLs / request lines
        $text = preg_replace('/\?[^\s"\'<>]*/', '?[redacted]', $text);
        // absolute project and system paths
        $text = str_replace([base_path() . '/', base_path()], ['', ''], $text);
        $text = preg_replace('#(?<![\w.])/(?:var|home|etc|usr|opt|tmp|root)/[^\s:"\'\)]*#', '[path]', $text);
        // bearer tokens and key-like assignments
        $text = preg_replace('/(Bearer\s+)[A-Za-z0-9._\-]+/i', '$1[token]', $text);
        $text = preg_replace('/((?:password|passwd|token|secret|api[_-]?key)\s*[=:]\s*)\S+/i', '$1[redacted]', $text);

        return $text;
    }

    public static function ip(?string $ip): ?string
    {
        if (! $ip) {
            return null;
        }

        if (str_contains($ip, ':')) {
            return implode(':', array_slice(explode(':', $ip), 0, 3)) . ':*';
        }

        $parts = explode('.', $ip);
        $parts[count($parts) - 1] = '*';

        return implode('.', $parts);
    }
}
