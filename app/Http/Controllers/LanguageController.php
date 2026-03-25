<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

class LanguageController extends Controller
{
    private const SUPPORTED = ['en', 'de'];

    public function switch(Request $request, string $locale): RedirectResponse
    {
        if (!in_array($locale, self::SUPPORTED, true)) {
            abort(404);
        }

        // Persist to session
        session(['locale' => $locale]);

        // Persist to authenticated user's settings
        if (auth()->check()) {
            $user = auth()->user();
            $settings = $user->settings;

            if ($settings) {
                $settings->update(['locale' => $locale]);
            } else {
                $user->settings()->create(['locale' => $locale]);
            }
        }

        return redirect()->back()->withHeaders([
            'Set-Cookie' => cookie()->forever('locale', $locale)->__toString(),
        ]);
    }
}
