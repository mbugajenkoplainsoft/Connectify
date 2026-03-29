<?php

namespace App\Support;

class GiphyUrl
{
    public static function isAllowed(?string $url): bool
    {
        if (! is_string($url) || $url === '' || strlen($url) > 512) {
            return false;
        }

        $parts = parse_url($url);

        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if ($scheme !== 'https') {
            return false;
        }

        return preg_match('/^(?:media\d*|i)\.giphy\.com$/', $host) === 1;
    }
}
