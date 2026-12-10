<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return to_route('settings')->with('success', 'Email address verified successfully.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        if ($user->isTemporaryAccount()) {
            return to_route('settings')->with('error', 'Change your email address before requesting verification.');
        }

        if ($user->hasVerifiedEmail()) {
            return to_route('settings')->with('error', 'Your email address is already verified.');
        }

        if (! $user->resendVerificationEmail()) {
            return to_route('settings')->with('error', 'Please wait before requesting another verification email.');
        }

        return to_route('settings')->with('success', 'A verification email has been sent to your email address.');
    }
}
