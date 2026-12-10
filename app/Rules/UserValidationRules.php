<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Validation\Rules\Password;

class UserValidationRules
{
    /**
     * @return array<int, string>
     */
    public static function name(): array
    {
        return ['string', 'min:2', 'max:255'];
    }

    /**
     * @return array<int, string>
     */
    public static function email(): array
    {
        return ['string', 'email', 'max:255'];
    }

    /**
     * @return array<int, string|Password>
     */
    public static function password(): array
    {
        return ['string', Password::default()];
    }

    public static function accessibleAccountEmail(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && User::isTemporaryEmail($value)) {
                $fail("The {$attribute} must use an email address you can access.");
            }
        };
    }
}
