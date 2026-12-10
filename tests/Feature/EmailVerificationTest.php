<?php

use App\Models\User;
use App\Notifications\EmailChangedVerification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

it('sends and fulfills the new-account verification email', function (): void {
    Notification::fake();

    $this->post(route('register'), [
        'name' => 'Email Owner',
        'email' => 'email-owner@example.org',
        'password' => 'secure-password',
        'password_confirmation' => 'secure-password',
    ])->assertRedirect(route('dashboard'));

    $user = User::where('email', 'email-owner@example.org')->firstOrFail();
    expect($user->email_verified_at)->toBeNull();
    expect($user->email_verification_sent_at)->not->toBeNull();

    $verificationUrl = null;
    Notification::assertSentTo(
        $user,
        VerifyEmail::class,
        function (VerifyEmail $notification, array $channels) use ($user, &$verificationUrl): bool {
            $mail = $notification->toMail($user);
            $verificationUrl = $mail->actionUrl;

            return $mail->actionText === 'Verify Email Address';
        },
    );
    Notification::assertNotSentTo($user, EmailChangedVerification::class);

    expect($verificationUrl)->toBeString();
    $this->actingAs($user)
        ->get($verificationUrl)
        ->assertRedirect(route('settings'));

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

it('rejects a signed verification link with a mismatched email hash', function (): void {
    $user = User::factory()->unverified()->create();
    $url = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('someone-else@example.org')],
    );

    $this->actingAs($user)
        ->get($url)
        ->assertForbidden();

    expect($user->fresh()->email_verified_at)->toBeNull();
});

it('resends a verification email only after the server cooldown expires', function (): void {
    $this->freezeTime();

    $user = User::factory()->unverified()->create([
        'email' => 'resend@example.org',
        'email_verification_sent_at' => now(),
    ]);
    Notification::fake();

    $this->actingAs($user)
        ->post(route('verification.send'))
        ->assertRedirect(route('settings'))
        ->assertSessionHas('error', 'Please wait before requesting another verification email.');

    Notification::assertSentToTimes($user, VerifyEmail::class, 0);

    $this->travel(5)->minutes();

    $this->actingAs($user)
        ->post(route('verification.send'))
        ->assertRedirect(route('settings'))
        ->assertSessionHas('success', 'A verification email has been sent to your email address.');

    Notification::assertSentToTimes($user, VerifyEmail::class, 1);
    expect($user->fresh()->email_verification_sent_at->toDateTimeString())
        ->toBe(now()->toDateTimeString());
});

it('resends the email-change notification for a changed email address', function (): void {
    $this->freezeTime();

    $user = User::factory()->unverified()->create([
        'email' => 'changed@example.org',
        'email_changed_at' => now()->subMinutes(5),
        'email_verification_sent_at' => now()->subMinutes(5),
    ]);
    Notification::fake();

    $this->actingAs($user)
        ->post(route('verification.send'))
        ->assertRedirect(route('settings'))
        ->assertSessionHas('success', 'A verification email has been sent to your email address.');

    Notification::assertSentTo($user, EmailChangedVerification::class);
    Notification::assertNotSentTo($user, VerifyEmail::class);
});

it('does not send a verification email for a temporary account', function (): void {
    $user = User::factory()->unverified()->create([
        'email' => 'temporary@example.com',
    ]);
    Notification::fake();

    $this->actingAs($user)
        ->post(route('verification.send'))
        ->assertRedirect(route('settings'))
        ->assertSessionHas('error', 'Change your email address before requesting verification.');

    Notification::assertNothingSent();
});
