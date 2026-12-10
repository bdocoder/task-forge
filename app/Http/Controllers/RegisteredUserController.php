<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\UserValidationRules;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class RegisteredUserController extends Controller
{
    public function create()
    {
        return inertia('auth/register');
    }

    public function store()
    {
        request()->validate([
            'name' => ['required', ...UserValidationRules::name()],
            'email' => [
                'required',
                ...UserValidationRules::email(),
                Rule::unique('users'),
                UserValidationRules::accessibleAccountEmail(),
            ],
            'password' => [
                'required',
                'confirmed',
                ...UserValidationRules::password(),
            ],
        ]);

        $user = User::create([
            'name' => request('name'),
            'email' => request('email'),
            'password' => request('password'),
        ]);

        Auth::login($user);
        $user->sendEmailVerificationNotification();

        return to_route('dashboard');
    }
}
