<?php

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

it('returns the same password reset response for known and unknown emails', function (): void {
    $user = User::factory()->create([
        'email' => 'password-owner@example.org',
    ]);
    Notification::fake();
    $message = 'If an account exists for that email address, a password reset link has been sent.';

    $this->from(route('password.request'))->post(route('password.email'), [
        'email' => $user->email,
    ])->assertRedirect(route('password.request'))
        ->assertSessionHas('success', $message);

    $this->from(route('password.request'))->post(route('password.email'), [
        'email' => 'unknown@example.org',
    ])->assertRedirect(route('password.request'))
        ->assertSessionHas('success', $message);

    Notification::assertSentTo($user, ResetPassword::class);
});

it('does not send a password reset notification to temporary accounts', function (): void {
    $user = User::factory()->create([
        'email' => 'anonymous-user@example.com',
    ]);
    Notification::fake();

    $this->from(route('password.request'))->post(route('password.email'), [
        'email' => $user->email,
    ])->assertRedirect(route('password.request'))
        ->assertSessionHas(
            'success',
            'If an account exists for that email address, a password reset link has been sent.',
        );

    Notification::assertNothingSent();
});

it('throttles password reset emails per account without changing the public response', function (): void {
    $this->freezeTime();

    $user = User::factory()->create([
        'email' => 'cooldown@example.org',
    ]);
    Notification::fake();
    $message = 'If an account exists for that email address, a password reset link has been sent.';

    $this->from(route('password.request'))->post(route('password.email'), [
        'email' => $user->email,
    ])->assertSessionHas('success', $message);

    $this->from(route('password.request'))->post(route('password.email'), [
        'email' => $user->email,
    ])->assertSessionHas('success', $message);

    Notification::assertSentToTimes($user, ResetPassword::class, 1);
});

it('resets an unverified users password, rotates the remember token, and consumes the reset token', function (): void {
    $user = User::factory()->unverified()->create([
        'email' => 'unverified@example.org',
        'password' => 'old-password',
        'remember_token' => 'existing-remember-token',
    ]);
    Notification::fake();
    Event::fake([PasswordReset::class]);

    $this->from(route('password.request'))->post(route('password.email'), [
        'email' => $user->email,
    ])->assertRedirect(route('password.request'));

    $token = null;
    $resetUrl = null;
    Notification::assertSentTo(
        $user,
        ResetPassword::class,
        function (ResetPassword $notification) use ($user, &$token, &$resetUrl): bool {
            $token = $notification->token;
            $resetUrl = $notification->toMail($user)->actionUrl;

            return true;
        },
    );

    expect($token)->toBeString()->not->toBeEmpty()
        ->and($resetUrl)->toBe(route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]));

    $this->post(route('password.store'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ])->assertRedirect(route('login'))
        ->assertSessionHas('success', 'Your password has been reset. You can now log in.');

    expect(Hash::check('new-secure-password', $user->fresh()->password))->toBeTrue()
        ->and($user->fresh()->email_verified_at)->toBeNull()
        ->and($user->fresh()->remember_token)->not->toBe('existing-remember-token');

    $this->assertDatabaseMissing('password_reset_tokens', [
        'email' => $user->email,
    ]);
    Event::assertDispatched(PasswordReset::class);
});

it('rejects invalid password reset tokens without changing the password', function (): void {
    $user = User::factory()->create([
        'email' => 'invalid-token@example.org',
        'password' => 'old-password',
    ]);

    $this->post(route('password.store'), [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ])->assertSessionHasErrors([
        'email' => 'This password reset link is invalid or has expired.',
    ]);

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();
});

it('rejects a password reset when confirmation does not match', function (): void {
    $user = User::factory()->create([
        'email' => 'mismatched-password@example.org',
        'password' => 'old-password',
    ]);
    $token = Password::createToken($user);

    $this->post(route('password.store'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-secure-password',
        'password_confirmation' => 'different-password',
    ])->assertSessionHasErrors([
        'password' => 'The password field confirmation does not match.',
    ]);

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();
    $this->assertDatabaseHas('password_reset_tokens', [
        'email' => $user->email,
    ]);
});

it('rejects expired password reset tokens without changing the password', function (): void {
    $this->freezeTime();

    $user = User::factory()->create([
        'email' => 'expired-token@example.org',
        'password' => 'old-password',
    ]);
    $token = Password::createToken($user);

    $this->travel(61)->minutes();

    $this->post(route('password.store'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ])->assertSessionHasErrors([
        'email' => 'This password reset link is invalid or has expired.',
    ]);

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();
});

it('allows a guest to reset their password through the recovery form', function (): void {
    $user = User::factory()->create([
        'email' => 'browser-reset@example.org',
        'password' => 'old-password',
    ]);
    $token = Password::createToken($user);

    visit(route('login'))
        ->click('@forgot-password')
        ->assertRoute('password.request')
        ->assertSee('Forgot your password?')
        ->assertNoJavaScriptErrors();

    visit(route('password.reset', [
        'token' => $token,
        'email' => $user->email,
    ]))
        ->fill('@password', 'new-secure-password')
        ->fill('@password-confirmation', 'new-secure-password')
        ->click('@continue')
        ->assertRoute('login')
        ->assertSee('Your password has been reset. You can now log in.')
        ->assertNoJavaScriptErrors();

    expect(Hash::check('new-secure-password', $user->fresh()->password))->toBeTrue();
});

it('limits password reset link requests to six per minute from the same source', function (): void {
    $user = User::factory()->create([
        'email' => 'rate-limit@example.org',
    ]);
    Notification::fake();

    for ($request = 0; $request < 6; $request++) {
        $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $user->email,
        ])->assertRedirect(route('password.request'))
            ->assertSessionHas('success');
    }

    $this->from(route('password.request'))->post(route('password.email'), [
        'email' => $user->email,
    ])->assertTooManyRequests();

    Notification::assertSentToTimes($user, ResetPassword::class, 1);
});
