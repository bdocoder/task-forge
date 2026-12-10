<?php

namespace App\Http\Controllers;

use App\Rules\UserValidationRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Inertia\Response;

class PasswordResetLinkController extends Controller
{
    private const string RESET_REQUEST_MESSAGE = 'If an account exists for that email address, a password reset link has been sent.';

    public function create(): Response
    {
        return inertia('auth/forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', ...UserValidationRules::email()],
        ]);

        Password::sendResetLink($validated);

        return back()->with('success', self::RESET_REQUEST_MESSAGE);
    }
}
