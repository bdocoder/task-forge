<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\UserValidationRules;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Inertia\Response;

class NewPasswordController extends Controller
{
    private const string INVALID_TOKEN_MESSAGE = 'This password reset link is invalid or has expired.';

    private const string RESET_SUCCESS_MESSAGE = 'Your password has been reset. You can now log in.';

    public function create(Request $request, string $token): Response
    {
        $email = $request->query('email');

        return inertia('auth/reset-password', [
            'email' => is_string($email) ? $email : '',
            'token' => $token,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', ...UserValidationRules::email()],
            'password' => ['required', 'confirmed', ...UserValidationRules::password()],
            'password_confirmation' => ['required'],
        ]);

        $status = Password::reset(
            $validated,
            static function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors([
                'email' => self::INVALID_TOKEN_MESSAGE,
            ]);
        }

        return to_route('login')->with('success', self::RESET_SUCCESS_MESSAGE);
    }
}
