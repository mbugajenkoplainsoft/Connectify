<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\Cookie;

class LocaleCookie
{
    public static function make(string $locale): Cookie
    {
        $secure = config('session.secure');

        if ($secure === null) {
            $secure = request()?->isSecure() ?? false;
        }

        return cookie()->forever(
            'locale',
            $locale,
            '/',
            config('session.domain'),
            $secure,
            true,
            false,
            config('session.same_site', 'lax'),
        );
    }
}
