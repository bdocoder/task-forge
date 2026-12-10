<?php

use App\Models\User;
use App\Notifications\EmailChangedVerification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

it('shares the temporary account state used by account guidance', function (): void {
    $user = User::factory()->create([
        'email' => 'temporary@example.com',
    ]);

    $this->actingAs($user)
        ->get(route('settings'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('isTemporaryAccount', true));
});

it('updates profile details and password without changing email verification', function (): void {
    $user = User::factory()->create([
        'name' => 'Original Name',
        'email' => 'original@example.org',
    ]);
    Notification::fake();

    $this->actingAs($user)
        ->patch(route('settings.update'), [
            'name' => 'Updated Name',
            'email' => $user->email,
            'password' => 'replacement-password',
            'password_confirmation' => 'replacement-password',
        ])
        ->assertRedirect(route('settings'))
        ->assertSessionHas('success', 'Settings updated successfully.');

    $user->refresh();
    expect($user->name)->toBe('Updated Name');
    expect(Hash::check('replacement-password', $user->password))->toBeTrue();
    expect($user->email_verified_at)->not->toBeNull();
    Notification::assertNothingSent();
});

it('rejects temporary example.com email addresses', function (string $email): void {
    $user = User::factory()->create([
        'email' => 'original@example.org',
    ]);

    $this->actingAs($user)
        ->patchJson(route('settings.update'), [
            'name' => 'Updated Name',
            'email' => $email,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'email' => 'The email must use an email address you can access.',
        ]);

    expect($user->fresh()->email)->toBe('original@example.org');
})->with([
    'lowercase domain' => 'temporary@example.com',
    'uppercase domain' => 'temporary@EXAMPLE.COM',
]);

it('resets email verification and sends a signed verification link when email changes', function (): void {
    $user = User::factory()->create([
        'email' => 'old@example.org',
    ]);
    Notification::fake();

    $this->actingAs($user)
        ->patch(route('settings.update'), [
            'name' => $user->name,
            'email' => 'new@example.org',
        ])
        ->assertRedirect(route('settings'))
        ->assertSessionHas('success', 'Settings updated. Check your new email address for a verification link.');

    $user->refresh();
    expect($user->email)->toBe('new@example.org');
    expect($user->email_verified_at)->toBeNull();
    expect($user->email_changed_at)->not->toBeNull();
    expect($user->email_verification_sent_at)->not->toBeNull();

    $verificationUrl = null;
    Notification::assertSentTo(
        $user,
        EmailChangedVerification::class,
        function (EmailChangedVerification $notification, array $channels) use ($user, &$verificationUrl): bool {
            $mail = $notification->toMail($user);
            $verificationUrl = $mail->actionUrl;

            return $mail->subject === 'Verify your new email address'
                && $mail->actionText === 'Verify new email address';
        },
    );
    Notification::assertNotSentTo($user, VerifyEmail::class);

    expect($verificationUrl)->toBeString();
    $this->actingAs($user)
        ->get($verificationUrl)
        ->assertRedirect(route('settings'));

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

it('shares an unverified email address on the settings page', function (): void {
    $user = User::factory()->unverified()->create([
        'email' => 'unverified@example.org',
    ]);

    $this->actingAs($user)
        ->get(route('settings'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('user.email', $user->email)
            ->where('user.email_verified_at', null)
            ->where('isTemporaryAccount', false)
            ->where('emailVerificationIsForChangedAddress', false)
            ->where('emailVerificationResendAfterSeconds', 0));
});

it('shares the cooldown and changed-email reason with the settings page', function (): void {
    $this->freezeTime();

    $user = User::factory()->unverified()->create([
        'email_changed_at' => now()->subMinute(),
        'email_verification_sent_at' => now()->subMinutes(4)->subSeconds(30),
    ]);

    $this->actingAs($user)
        ->get(route('settings'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('emailVerificationIsForChangedAddress', true)
            ->where('emailVerificationResendAfterSeconds', 30));
});

it('shares a verified email address on the settings page', function (): void {
    $user = User::factory()->create([
        'email' => 'verified@example.org',
    ]);

    $this->actingAs($user)
        ->get(route('settings'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('user.email', $user->email)
            ->where('user.email_verified_at', fn ($value) => $value !== null)
            ->where('isTemporaryAccount', false));
});
