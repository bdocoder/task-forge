<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

it('can register', function (): void {
    Notification::fake();

    visit(route('register'))
        ->fill('@name', 'John Doe')
        ->fill('@email', 'test@example.org')
        ->fill('@password', 'password')
        ->fill('@password-confirmation', 'password')
        ->click('@continue')
        ->assertRoute('dashboard');

    $this->assertAuthenticated();

    $user = User::where('email', 'test@example.org')->firstOrFail();
    expect($user->email_verified_at)->toBeNull();
    Notification::assertSentTo($user, VerifyEmail::class);
});

it('rejects empty fields', function (): void {
    visit(route('register'))
        ->click('@continue')
        ->assertRoute('register')
        ->assertSee('The name field is required.')
        ->assertSee('The email field is required.')
        ->assertSee('The password field is required.');
});

it('rejects invalid email formats', function (): void {
    $this->post(route('register'), [
        'email' => 'person',
    ])->assertSessionHasErrors(['email' => 'The email field must be a valid email address.']);
});

it('rejects duplicate emails', function (): void {
    $user = User::factory()->create();

    visit(route('register'))
        ->fill('@name', 'John Doe')
        ->fill('@email', $user->email)
        ->fill('@password', 'password')
        ->fill('@password-confirmation', 'password')
        ->click('@continue')
        ->assertRoute('register')
        ->assertSee('The email has already been taken.');
});

it('requires password confirmation', function (): void {
    visit(route('register'))
        ->fill('@password', 'password')
        ->click('@continue')
        ->assertRoute('register')
        ->assertSee('The password field confirmation does not match.');
});

it('rejects short passwords', function (): void {
    visit(route('register'))
        ->fill('@password', 'pass')
        ->fill('@password-confirmation', 'pass')
        ->click('@continue')
        ->assertRoute('register')
        ->assertSee('The password field must be at least 8 characters.');
});

it('rejects short names', function (): void {
    visit(route('register'))
        ->fill('@name', 'Y')
        ->click('@continue')
        ->assertRoute('register')
        ->assertSee('The name field must be at least 2 characters.');
});

it('rejects names longer than the database column limit', function (): void {
    $this->post(route('register'), [
        'name' => str_repeat('N', 256),
        'email' => 'person@example.org',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('name');
});

it('rejects emails longer than the database column limit', function (): void {
    $this->post(route('register'), [
        'name' => 'Valid Name',
        'email' => str_repeat('a', 244).'@example.org',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('email');
});

it('rejects inaccessible temporary account email addresses', function (): void {
    $this->post(route('register'), [
        'name' => 'Valid Name',
        'email' => 'person@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors([
        'email' => 'The email must use an email address you can access.',
    ]);
});
