<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\UserValidationRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return Inertia::render('dashboard/settings', [
            'emailVerificationIsForChangedAddress' => $user->email_changed_at !== null,
            'emailVerificationResendAfterSeconds' => $user->verificationEmailResendAfterSeconds(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $validated = $request->validate([
            'name' => ['required', ...UserValidationRules::name()],
            'email' => [
                'required',
                ...UserValidationRules::email(),
                Rule::unique('users')->ignore($user->id),
                UserValidationRules::accessibleAccountEmail(),
            ],
            'password' => [
                'nullable',
                'confirmed',
                ...UserValidationRules::password(),
            ],
        ]);

        $emailChanged = $user->email !== $validated['email'];

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if ($request->filled('password')) {
            $user->password = $validated['password'];
        }

        if ($emailChanged) {
            $user->email_verified_at = null;
            $user->email_changed_at = now();
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailChangedVerificationNotification();
        }

        return to_route('settings')->with(
            'success',
            $emailChanged
                ? 'Settings updated. Check your new email address for a verification link.'
                : 'Settings updated successfully.',
        );
    }
}
