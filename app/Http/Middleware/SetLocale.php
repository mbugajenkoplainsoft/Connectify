<?php

namespace App\Http\Middleware;

use App\Support\LocaleCookie;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Supported locales.
     */
    private const SUPPORTED = ['en', 'de'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolveLocale($request);

        App::setLocale($locale);

        // Keep the cookie in sync so the locale persists across sessions
        $response = $next($request);
        $persistedLocale = $this->resolveLocale($request);

        if ($response instanceof \Illuminate\Http\Response || $response instanceof \Illuminate\Http\RedirectResponse) {
            $response->cookie(LocaleCookie::make($persistedLocale));
        }

        return $response;
    }

    private function resolveLocale(Request $request): string
    {
        // 1. Authenticated user setting (highest priority)
        if (auth()->check()) {
            $settings = auth()->user()->settings;
            if ($settings && in_array($settings->locale, self::SUPPORTED, true)) {
                // Also write to session so it's available before auth bootstraps
                session(['locale' => $settings->locale]);
                return $settings->locale;
            }
        }

        // 2. Session (set by the language-switch endpoint)
        $sessionLocale = session('locale');
        if (is_string($sessionLocale) && in_array($sessionLocale, self::SUPPORTED, true)) {
            return $sessionLocale;
        }

        // 3. Cookie fallback
        $cookieLocale = $request->cookie('locale');
        if (is_string($cookieLocale) && in_array($cookieLocale, self::SUPPORTED, true)) {
            return $cookieLocale;
        }

        // 4. App default
        return config('app.locale', 'en');
    }
}
