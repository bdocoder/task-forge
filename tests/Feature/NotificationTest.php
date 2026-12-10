<?php

use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\MemberRemovedNotification;
use App\Notifications\TicketAssignedNotification;
use App\Notifications\TicketEditedNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

function createNotificationRecordForNotificationFeatureTest(
    User $user,
    array $data = [],
    ?Carbon $readAt = null,
    string $type = TicketAssignedNotification::class,
    ?Carbon $createdAt = null,
): DatabaseNotification {
    return $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => $type,
        'data' => $data,
        'read_at' => $readAt,
        'created_at' => $createdAt ?? now(),
    ]);
}

test('ticket notifications expose a stable project-scoped payload', function (): void {
    $project = Project::factory()->create();
    $ticket = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
        'title' => 'Review the notification center',
    ]);

    expect((new TicketAssignedNotification($ticket))->toArray($project->owner))
        ->toBe([
            'title' => 'Review the notification center',
            'message' => 'You have been assigned a ticket.',
            'ticket_id' => $ticket->id,
            'project_id' => $project->id,
        ])
        ->and((new TicketEditedNotification($ticket))->toArray($project->owner))
        ->toBe([
            'title' => 'Review the notification center',
            'message' => 'A ticket has been updated.',
            'ticket_id' => $ticket->id,
            'project_id' => $project->id,
        ]);
});

test('member removal notifications expose a stable payload and mail copy', function (): void {
    $project = Project::factory()->create([
        'title' => 'Shared roadmap',
    ]);
    $user = User::factory()->create();
    $notification = new MemberRemovedNotification($project);
    $mail = $notification->toMail($user);

    expect($notification->via($user))->toBe(['mail', 'database']);
    expect($notification->toArray($user))->toBe([
        'title' => 'Removed from Shared roadmap',
        'message' => "You were removed from {$project->title}.",
        'project_id' => $project->id,
    ]);
    expect($mail->introLines)->toBe([
        "You were removed from {$project->title}.",
    ]);
});

test('notification listing returns all and only the signed-in user notifications with safe payloads', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $unread = createNotificationRecordForNotificationFeatureTest($user, [
        'title' => 'Assigned ticket',
        'message' => 'You have been assigned a ticket.',
        'ticket_id' => 12,
        'project_id' => 6,
        'internal_note' => 'private',
    ]);
    $read = createNotificationRecordForNotificationFeatureTest(
        $user,
        ['title' => 'Previously read'],
        now(),
    );
    $unknown = createNotificationRecordForNotificationFeatureTest(
        $user,
        ['message' => 'Do not expose unknown payloads', 'token' => 'private'],
        null,
        'App\\Notifications\\UnknownNotification',
    );
    $removed = createNotificationRecordForNotificationFeatureTest(
        $user,
        [
            'title' => 'Removed from Shared roadmap',
            'message' => 'You were removed from this project.',
            'project_id' => 7,
            'ticket_id' => 99,
            'member_email' => 'private@example.test',
        ],
        null,
        MemberRemovedNotification::class,
    );
    createNotificationRecordForNotificationFeatureTest($otherUser, ['title' => 'Other user']);

    $response = $this->actingAs($user)
        ->getJson(route('notifications.index'))
        ->assertOk()
        ->assertJsonCount(4, 'notifications')
        ->assertJsonFragment(['title' => 'Assigned ticket'])
        ->assertJsonFragment(['title' => 'Previously read'])
        ->assertJsonFragment(['title' => 'Removed from Shared roadmap'])
        ->assertJsonMissing(['title' => 'Other user'])
        ->assertJsonMissing(['internal_note' => 'private'])
        ->assertJsonMissing(['token' => 'private'])
        ->assertJsonPath('next_cursor', null);
    $response->assertJsonMissing(['member_email' => 'private@example.test']);

    $records = collect($response->json('notifications'))->keyBy('id');
    expect($records->keys()->sort()->values()->all())
        ->toEqualCanonicalizing([$unread->id, $read->id, $unknown->id, $removed->id]);

    expect(array_keys($records->get($unread->id)))
        ->toEqualCanonicalizing(['id', 'type', 'data', 'read_at', 'created_at'])
        ->and($records->get($unread->id)['data'])
        ->toBe([
            'title' => 'Assigned ticket',
            'message' => 'You have been assigned a ticket.',
            'ticket_id' => 12,
            'project_id' => 6,
        ])
        ->and($records->get($read->id)['read_at'])
        ->not->toBeNull()
        ->and($records->get($unknown->id)['data'])
        ->toBe([])
        ->and($records->get($removed->id)['data'])
        ->toBe([
            'title' => 'Removed from Shared roadmap',
            'message' => 'You were removed from this project.',
            'project_id' => 7,
        ])
        ->and($records)
        ->toHaveCount(4);
});

test('notification listing requires authentication', function (): void {
    $this->get(route('notifications.index'))
        ->assertRedirect(route('login'));
});

test('notification listing returns an empty page without a cursor when there are no notifications', function (): void {
    $this->actingAs(User::factory()->create())
        ->getJson(route('notifications.index'))
        ->assertOk()
        ->assertJsonCount(0, 'notifications')
        ->assertJsonPath('next_cursor', null);
});

test('notification listing returns exactly fifty notifications without a cursor when there are fifty', function (): void {
    $user = User::factory()->create();

    for ($index = 0; $index < 50; $index++) {
        createNotificationRecordForNotificationFeatureTest(
            $user,
            ['title' => "Notification {$index}"],
            null,
            TicketAssignedNotification::class,
            now()->subSeconds($index),
        );
    }

    $this->actingAs($user)
        ->getJson(route('notifications.index'))
        ->assertOk()
        ->assertJsonCount(50, 'notifications')
        ->assertJsonPath('next_cursor', null);
});

test('notification listing cursor pages contain only owned notifications without overlap', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $ownedNotifications = [];

    for ($index = 0; $index < 53; $index++) {
        $ownedNotifications[] = createNotificationRecordForNotificationFeatureTest(
            $user,
            [
                'title' => "Owned notification {$index}",
                'private_note' => 'private',
            ],
            null,
            TicketAssignedNotification::class,
            now()->subSeconds($index),
        );
    }

    for ($index = 0; $index < 3; $index++) {
        createNotificationRecordForNotificationFeatureTest(
            $otherUser,
            ['title' => "Other notification {$index}"],
        );
    }

    $firstPage = $this->actingAs($user)
        ->getJson(route('notifications.index'))
        ->assertOk()
        ->assertJsonCount(50, 'notifications')
        ->assertJsonMissing(['title' => 'Other notification 0'])
        ->assertJsonMissing(['private_note' => 'private']);

    $firstIds = array_column($firstPage->json('notifications'), 'id');
    expect($firstIds)->toBe(
        collect($ownedNotifications)->take(50)->pluck('id')->all(),
    );

    $cursor = $firstPage->json('next_cursor');
    expect($cursor)->toBeString()->not->toBeEmpty();

    $secondPage = $this->getJson(route('notifications.index', ['cursor' => $cursor]))
        ->assertOk()
        ->assertJsonCount(3, 'notifications')
        ->assertJsonPath('next_cursor', null)
        ->assertJsonMissing(['title' => 'Other notification 0']);

    $secondIds = array_column($secondPage->json('notifications'), 'id');
    expect($secondIds)->toBe(
        collect($ownedNotifications)->slice(50)->pluck('id')->all(),
    );
    expect(array_intersect($firstIds, $secondIds))->toBe([]);
});

test('unread notifications can be cursor paged independently of newer read notifications', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    for ($index = 0; $index < 51; $index++) {
        createNotificationRecordForNotificationFeatureTest(
            $user,
            ['title' => "Read notification {$index}"],
            now(),
            TicketAssignedNotification::class,
            now()->subSeconds($index),
        );
    }

    for ($index = 0; $index < 51; $index++) {
        createNotificationRecordForNotificationFeatureTest(
            $user,
            ['title' => "Unread notification {$index}"],
            null,
            TicketAssignedNotification::class,
            now()->subSeconds(100 + $index),
        );
    }

    createNotificationRecordForNotificationFeatureTest(
        $otherUser,
        ['title' => 'Other unread notification'],
    );

    $allPage = $this->actingAs($user)
        ->getJson(route('notifications.index'))
        ->assertOk()
        ->assertJsonCount(50, 'notifications')
        ->assertJsonMissing(['title' => 'Unread notification 0']);

    $unreadPage = $this->getJson(route('notifications.index', ['filter' => 'unread']))
        ->assertOk()
        ->assertJsonCount(50, 'notifications')
        ->assertJsonMissing(['title' => 'Other unread notification'])
        ->assertJsonMissing(['title' => 'Read notification 0']);

    $unreadCursor = $unreadPage->json('next_cursor');
    expect($unreadCursor)->toBeString()->not->toBeEmpty();

    $lastUnreadPage = $this->getJson(route('notifications.index', [
        'filter' => 'unread',
        'cursor' => $unreadCursor,
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'notifications')
        ->assertJsonPath('notifications.0.data.title', 'Unread notification 50')
        ->assertJsonPath('next_cursor', null);

    expect($allPage->json('notifications.0.data.title'))->toBe('Read notification 0');
});

test('a user can mark their own notification as read but cannot mark another users notification', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $ownedNotification = createNotificationRecordForNotificationFeatureTest($user);
    $otherNotification = createNotificationRecordForNotificationFeatureTest($otherUser);

    $this->actingAs($user)
        ->postJson(route('notifications.read', $otherNotification->id))
        ->assertNotFound();

    $this->assertDatabaseHas('notifications', [
        'id' => $otherNotification->id,
        'read_at' => null,
    ]);

    $this->postJson(route('notifications.read', $ownedNotification->id))
        ->assertRedirect();

    $this->assertDatabaseHas('notifications', [
        'id' => $ownedNotification->id,
    ]);
    expect($ownedNotification->fresh()->read_at)->not->toBeNull();
});

test('mark all read updates only the signed-in users unread notifications', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $unread = createNotificationRecordForNotificationFeatureTest($user);
    $alreadyRead = createNotificationRecordForNotificationFeatureTest($user, [], now());
    $otherUnread = createNotificationRecordForNotificationFeatureTest($otherUser);

    $this->actingAs($user)
        ->postJson(route('notifications.read-all'))
        ->assertRedirect();

    expect($unread->fresh()->read_at)
        ->not->toBeNull()
        ->and($alreadyRead->fresh()->read_at)
        ->not->toBeNull()
        ->and($otherUnread->fresh()->read_at)
        ->toBeNull();
});

test('a user can delete their own notification but cannot delete another users notification', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $ownedNotification = createNotificationRecordForNotificationFeatureTest($user);
    $otherNotification = createNotificationRecordForNotificationFeatureTest($otherUser);

    $this->actingAs($user)
        ->deleteJson(route('notifications.destroy', $otherNotification->id))
        ->assertNotFound();

    $this->assertDatabaseHas('notifications', ['id' => $otherNotification->id]);

    $this->deleteJson(route('notifications.destroy', $ownedNotification->id))
        ->assertRedirect();

    $this->assertDatabaseMissing('notifications', ['id' => $ownedNotification->id]);
});

test('delete all removes only the signed-in users notifications', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $ownedNotifications = [
        createNotificationRecordForNotificationFeatureTest($user),
        createNotificationRecordForNotificationFeatureTest($user),
    ];
    $otherNotification = createNotificationRecordForNotificationFeatureTest($otherUser);

    $this->actingAs($user)
        ->deleteJson(route('notifications.destroy-all'))
        ->assertRedirect();

    foreach ($ownedNotifications as $notification) {
        $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
    }

    $this->assertDatabaseHas('notifications', ['id' => $otherNotification->id]);
});
