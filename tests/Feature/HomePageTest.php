<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the homepage to guests', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->where('user', null));
});

it('shows the signed-in user on the homepage', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->where('user.id', $user->id));
});
