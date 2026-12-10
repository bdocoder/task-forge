<?php

use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

it('can login', function (): void {
    $user = User::factory()->create([
        'password' => 'password',
    ]);

    visit(route('login'))
        ->fill('@email', $user->email)
        ->fill('@password', 'password')
        ->click('@continue')
        ->assertRoute('dashboard');

    $this->assertAuthenticated();
});

it('continues to accept existing temporary accounts', function (): void {
    $user = User::factory()->create([
        'email' => 'anonymous-user@example.com',
        'password' => 'password',
    ]);

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('rejects empty fields', function (): void {
    visit(route('login'))
        ->click('@continue')
        ->assertRoute('login')
        ->assertSee('The email field is required.')
        ->assertSee('The password field is required.');
});

it('rejects invalid email formats', function (): void {
    $this->post(route('login'), [
        'email' => 'person',
        'password' => 'password',
    ])->assertSessionHasErrors(['email' => 'The email field must be a valid email address.']);
});

it('identifies an unknown email address during login', function (): void {
    visit(route('login'))
        ->fill('@email', 'missing@example.com')
        ->fill('@password', 'password')
        ->click('@continue')
        ->assertRoute('login')
        ->assertSee('The provided email does not exist.');
});

it('identifies an incorrect password during login', function (): void {
    $user = User::factory()->create([
        'password' => 'password',
    ]);

    visit(route('login'))
        ->fill('@email', $user->email)
        ->fill('@password', 'wrong-password')
        ->click('@continue')
        ->assertRoute('login')
        ->assertSee('Incorrect password');
});

it('uses distinct login errors for unknown emails and incorrect passwords', function (): void {
    $user = User::factory()->create([
        'password' => 'password',
    ]);

    $this->post(route('login'), [
        'email' => 'missing@example.com',
        'password' => 'password',
    ])->assertSessionHasErrors([
        'email' => 'The provided email does not exist.',
    ]);

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'incorrect-password',
    ])->assertSessionHasErrors([
        'password' => 'Incorrect password',
    ]);

    $this->assertGuest();
});

it('rejects short passwords', function (): void {
    $user = User::factory()->create();

    visit(route('login'))
        ->fill('@email', $user->email)
        ->fill('@password', 'pass')
        ->click('@continue')
        ->assertRoute('login')
        ->assertSee('The password field must be at least 8 characters.');
});

it('creates a temporary account and sample project', function (): void {
    $response = $this->post(route('quick-login'));

    $response->assertRedirect();

    $user = User::where('name', 'Anonymous User')->latest('id')->firstOrFail();

    expect($user->email)->toEndWith('@example.com');
    expect(Hash::check('password', $user->password))->toBeTrue();
    $this->assertAuthenticatedAs($user);

    $project = Project::where('owner_id', $user->id)->firstOrFail();
    expect($project->title)->toBe('Website Launch');
    expect($project->members()->where('users.id', $user->id)->exists())->toBeTrue();

    expect(Ticket::where('project_id', $project->id)->count())->toBe(4);
});

it('logs out an authenticated user with a post request', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest();
});

it('keeps guest users unauthenticated when they post to logout', function (): void {
    $this->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('rejects get requests to logout with a 405 status', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('logout'))
        ->assertStatus(405);
});

it('rejects the eleventh quick login request without creating records', function (): void {
    for ($request = 0; $request < 10; $request++) {
        $this->post(route('quick-login'))->assertRedirect();
        Auth::logout();
    }

    $recordCounts = [
        User::count(),
        Project::count(),
        Ticket::count(),
    ];

    expect($recordCounts)->toBe([10, 10, 40]);

    $this->post(route('quick-login'))->assertTooManyRequests();

    expect([
        User::count(),
        Project::count(),
        Ticket::count(),
    ])->toBe($recordCounts);
});

it('limits password login to six attempts per minute', function (): void {
    for ($request = 0; $request < 6; $request++) {
        $this->post(route('login'), [
            'email' => 'missing@example.com',
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors([
            'email' => 'The provided email does not exist.',
        ]);
    }

    $this->assertGuest();

    $this->post(route('login'), [
        'email' => 'missing@example.com',
        'password' => 'incorrect-password',
    ])->assertTooManyRequests();

    $this->assertGuest();
});
