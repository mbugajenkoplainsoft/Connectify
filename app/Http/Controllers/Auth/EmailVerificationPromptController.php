<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationPromptController extends Controller
{
    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        // Always show the notice right after registration; otherwise skip if already verified.
        if ($request->user()->hasVerifiedEmail() && !session('just_registered')) {
            return redirect()->intended(route('hub', absolute: false));
        }

        return view('auth.verify-email');
    }
}
