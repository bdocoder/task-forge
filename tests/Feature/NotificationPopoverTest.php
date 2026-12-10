<?php

use App\Models\User;
use App\Notifications\MemberRemovedNotification;
use App\Notifications\TicketAssignedNotification;
use Illuminate\Support\Str;

test('notifications without a destination cannot be opened', function (): void {
    $user = User::factory()->create([
        'email' => 'notification-user@example.org',
        'password' => 'password',
    ]);

    $withoutUrl = $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => MemberRemovedNotification::class,
        'data' => [
            'title' => 'Removed from a project',
            'message' => 'Your membership was removed.',
            'project_id' => 4,
        ],
    ]);
    $withUrl = $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => TicketAssignedNotification::class,
        'data' => [
            'title' => 'Ticket assigned',
            'message' => 'You have been assigned a ticket.',
            'ticket_id' => 12,
            'project_id' => 4,
        ],
    ]);

    $page = visit(route('login'))
        ->fill('@email', $user->email)
        ->fill('@password', 'password')
        ->click('@continue')
        ->assertRoute('dashboard')
        ->click('@notifications-toggle')
        ->assertSee('Removed from a project')
        ->assertDisabled("@notification-{$withoutUrl->id}")
        ->assertNoJavaScriptErrors();

    $page->assertScript(
        "document.querySelector('[data-test=\"notification-{$withUrl->id}\"]').disabled",
        false,
    );
});

test('notification popover loads older notifications and resets when filtering unread', function (): void {
    $user = User::factory()->create([
        'email' => 'notification-pages@example.org',
        'password' => 'password',
    ]);

    for ($index = 0; $index < 51; $index++) {
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => TicketAssignedNotification::class,
            'data' => [
                'title' => "Read notification {$index}",
                'message' => 'A ticket has been updated.',
                'ticket_id' => 12,
                'project_id' => 4,
            ],
            'read_at' => now(),
            'created_at' => now()->subSeconds($index),
        ]);
    }

    $unreadNotification = $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => TicketAssignedNotification::class,
        'data' => [
            'title' => 'Older unread notification',
            'message' => 'A ticket has been updated.',
            'ticket_id' => 12,
            'project_id' => 4,
        ],
        'created_at' => now()->subSeconds(100),
    ]);

    $page = visit(route('login'))
        ->fill('@email', $user->email)
        ->fill('@password', 'password')
        ->click('@continue')
        ->assertRoute('dashboard')
        ->click('@notifications-toggle')
        ->assertSee('Read notification 0')
        ->assertDontSee('Older unread notification')
        ->click('@load-more-notifications')
        ->assertSee('Older unread notification')
        ->click('@notification-filter-unread')
        ->assertSee('Older unread notification')
        ->assertDontSee('Read notification 0')
        ->assertNoJavaScriptErrors();

    $page->assertScript(
        "document.querySelector('[data-test=\"notification-{$unreadNotification->id}\"]') !== null",
        true,
    );
});
