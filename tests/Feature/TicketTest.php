<?php

use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssignedNotification;
use App\Notifications\TicketEditedNotification;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

test('can create a ticket', function (): void {
    $project = Project::factory()->create();
    $member = User::factory()->create();
    $project->addMember($member->id);

    Notification::fake();

    $this->actingAs($project->owner)
        ->post(route('ticket.store', $project->id), [
            'title' => 'Clear the route cache',
            'type' => TicketType::FEATURE->value,
            'assignee_id' => $project->owner->id,
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseCount('tickets', 1);
    Notification::assertSentTo($project->owner, TicketAssignedNotification::class);
});

test('the ticket assignment notification links to its project-scoped show route', function (): void {
    $project = Project::factory()->create();
    $ticket = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
        'assignee_id' => $project->owner_id,
    ]);

    $mail = (new TicketAssignedNotification($ticket))->toMail($project->owner);

    expect($mail->actionUrl)->toBe(route('ticket.show', [
        'project' => $project->id,
        'ticket' => $ticket->id,
    ]));
});

test('can create an unassigned ticket', function (): void {
    $project = Project::factory()->create();

    Notification::fake();

    $this->actingAs($project->owner)
        ->post(route('ticket.store', $project), [
            'title' => 'Add project ticket filters',
            'description' => 'Create this without an assignee.',
            'type' => TicketType::FEATURE->value,
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('tickets', [
        'project_id' => $project->id,
        'title' => 'Add project ticket filters',
        'assignee_id' => null,
    ]);
    Notification::assertNothingSent();
});

test('ticket creation accepts a 255-character description', function (): void {
    $project = Project::factory()->create();
    $description = str_repeat('a', 255);

    Notification::fake();

    $this->actingAs($project->owner)
        ->post(route('ticket.store', $project), [
            'title' => 'Add project ticket filters',
            'description' => $description,
            'type' => TicketType::FEATURE->value,
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('tickets', [
        'project_id' => $project->id,
        'description' => $description,
    ]);
});

test('ticket creation rejects a 256-character description without creating a ticket', function (): void {
    $project = Project::factory()->create();

    Notification::fake();

    $this->actingAs($project->owner)
        ->post(route('ticket.store', $project), [
            'title' => 'Add project ticket filters',
            'description' => str_repeat('a', 256),
            'type' => TicketType::FEATURE->value,
        ])
        ->assertSessionHasErrors('description');

    $this->assertDatabaseCount('tickets', 0);
    Notification::assertNothingSent();
});

test('ticket creation reports validation errors without creating a ticket', function (): void {
    $project = Project::factory()->create();

    Notification::fake();

    $this->actingAs($project->owner)
        ->post(route('ticket.store', $project), [
            'title' => '',
            'type' => 'invalid',
        ])
        ->assertSessionHasErrors(['title', 'type']);

    $this->assertDatabaseCount('tickets', 0);
    Notification::assertNothingSent();
});

test('completing a ticket records its resolution time and notifies its author but not the editing assignee', function (): void {
    $project = Project::factory()->create();
    $assignee = User::factory()->create();
    $project->addMember($assignee->id);
    $ticket = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
        'assignee_id' => $assignee->id,
    ]);

    Notification::fake();
    $this->travelTo('2026-11-09 12:00:00');

    $this->actingAs($assignee)
        ->put(route('ticket.update', [$project->id, $ticket->id]), [
            'title' => 'Updated ticket',
            'description' => 'Updated details',
            'type' => TicketType::BUG->value,
            'status' => TicketStatus::COMPLETED->value,
            'assignee_id' => $assignee->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Ticket updated successfully');

    $this->assertDatabaseHas('tickets', [
        'id' => $ticket->id,
        'title' => 'Updated ticket',
        'description' => 'Updated details',
        'status' => TicketStatus::COMPLETED->value,
        'resolved_at' => '2026-11-09 12:00:00',
    ]);
    Notification::assertSentTo($ticket->author, TicketEditedNotification::class);
    Notification::assertNotSentTo($assignee, TicketEditedNotification::class);
});

test('ticket updates accept a 255-character description', function (): void {
    $project = Project::factory()->create();
    $ticket = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
    ]);
    $description = str_repeat('a', 255);

    Notification::fake();

    $this->actingAs($project->owner)
        ->put(route('ticket.update', [$project->id, $ticket->id]), [
            'title' => $ticket->title,
            'description' => $description,
            'type' => $ticket->type->value,
            'status' => $ticket->status->value,
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('tickets', [
        'id' => $ticket->id,
        'description' => $description,
    ]);
});

test('ticket updates reject a 256-character description without updating the ticket', function (): void {
    $project = Project::factory()->create();
    $ticket = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
    ]);

    Notification::fake();

    $this->actingAs($project->owner)
        ->put(route('ticket.update', [$project->id, $ticket->id]), [
            'title' => 'Invalid update',
            'description' => str_repeat('a', 256),
            'type' => $ticket->type->value,
            'status' => $ticket->status->value,
        ])
        ->assertSessionHasErrors('description');

    $this->assertDatabaseHas('tickets', [
        'id' => $ticket->id,
        'title' => $ticket->title,
        'description' => $ticket->description,
    ]);
    Notification::assertNothingSent();
});

test('updating a ticket without changing its assignee sends an edited notification only', function (): void {
    $project = Project::factory()->create();
    $assignee = User::factory()->create();
    $project->addMember($assignee->id);
    $ticket = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
        'assignee_id' => $assignee->id,
        'description' => 'Short ticket details.',
    ]);

    Notification::fake();

    $this->actingAs($project->owner)
        ->put(route('ticket.update', [$project->id, $ticket->id]), [
            'title' => 'Updated ticket',
            'description' => $ticket->description,
            'type' => $ticket->type->value,
            'status' => $ticket->status->value,
            'assignee_id' => (string) $assignee->id,
        ])
        ->assertSessionHas('success', 'Ticket updated successfully');

    Notification::assertSentTo($assignee, TicketEditedNotification::class);
    Notification::assertNotSentTo($assignee, TicketAssignedNotification::class);
});

test('changing a ticket assignee notifies the old assignee about the edit and assigns the new one', function (): void {
    $project = Project::factory()->create();
    $oldAssignee = User::factory()->create();
    $newAssignee = User::factory()->create();
    $project->addMember($oldAssignee->id);
    $project->addMember($newAssignee->id);
    $ticket = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
        'assignee_id' => $oldAssignee->id,
    ]);

    Notification::fake();

    $this->actingAs($project->owner)
        ->put(route('ticket.update', [$project->id, $ticket->id]), [
            'title' => 'Reassigned ticket',
            'description' => $ticket->description,
            'type' => $ticket->type->value,
            'status' => $ticket->status->value,
            'assignee_id' => $newAssignee->id,
        ])
        ->assertSessionHas('success', 'Ticket updated successfully');

    $this->assertDatabaseHas('tickets', [
        'id' => $ticket->id,
        'assignee_id' => $newAssignee->id,
    ]);
    Notification::assertSentTo($oldAssignee, TicketEditedNotification::class);
    Notification::assertNotSentTo($oldAssignee, TicketAssignedNotification::class);
    Notification::assertSentTo($newAssignee, TicketAssignedNotification::class);
    Notification::assertNotSentTo($newAssignee, TicketEditedNotification::class);
});

test('reopening a ticket clears its resolution time and notifies only the assignee', function (): void {
    $project = Project::factory()->create();
    $assignee = User::factory()->create();
    $project->addMember($assignee->id);
    $ticket = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
        'assignee_id' => $assignee->id,
        'description' => 'Short ticket details.',
        'status' => TicketStatus::COMPLETED,
        'resolved_at' => '2026-11-08 10:00:00',
    ]);

    Notification::fake();

    $this->actingAs($project->owner)
        ->put(route('ticket.update', [$project->id, $ticket->id]), [
            'title' => $ticket->title,
            'description' => $ticket->description,
            'type' => $ticket->type->value,
            'status' => TicketStatus::IN_PROGRESS->value,
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Ticket updated successfully');

    $this->assertDatabaseHas('tickets', [
        'id' => $ticket->id,
        'status' => TicketStatus::IN_PROGRESS->value,
        'resolved_at' => null,
    ]);
    Notification::assertNotSentTo($ticket->author, TicketEditedNotification::class);
    Notification::assertSentTo($assignee, TicketEditedNotification::class);
});

test('an invalid ticket status is rejected without updating or notifying', function (): void {
    $project = Project::factory()->create();
    $ticket = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
    ]);

    Notification::fake();

    $this->actingAs($project->owner)
        ->put(route('ticket.update', [$project->id, $ticket->id]), [
            'title' => 'Invalid update',
            'description' => $ticket->description,
            'type' => $ticket->type->value,
            'status' => 'invalid',
        ])
        ->assertSessionHasErrors('status');

    $this->assertDatabaseHas('tickets', [
        'id' => $ticket->id,
        'title' => $ticket->title,
        'status' => TicketStatus::NOT_STARTED->value,
    ]);
    Notification::assertNothingSent();
});

test('an assignee outside the project is rejected without updating or notifying', function (): void {
    $project = Project::factory()->create();
    $ticket = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
    ]);
    $outsideMember = User::factory()->create();

    Notification::fake();

    $this->actingAs($project->owner)
        ->put(route('ticket.update', [$project->id, $ticket->id]), [
            'title' => 'Updated ticket',
            'description' => $ticket->description,
            'type' => $ticket->type->value,
            'status' => TicketStatus::IN_PROGRESS->value,
            'assignee_id' => $outsideMember->id,
        ])
        ->assertSessionHasErrors('assignee_id');

    $this->assertDatabaseHas('tickets', [
        'id' => $ticket->id,
        'title' => $ticket->title,
        'assignee_id' => null,
    ]);
    Notification::assertNothingSent();
});

test('a ticket cannot be updated through a different project route', function (): void {
    $project = Project::factory()->create();
    $otherProject = Project::factory()->create();
    $ticket = Ticket::factory()->create([
        'project_id' => $otherProject->id,
        'author_id' => $otherProject->owner_id,
    ]);

    Notification::fake();

    $this->actingAs($project->owner)
        ->put(route('ticket.update', [$project->id, $ticket->id]), [
            'title' => 'Invalid update',
            'description' => $ticket->description,
            'type' => $ticket->type->value,
            'status' => TicketStatus::IN_PROGRESS->value,
        ])
        ->assertNotFound();

    $this->assertDatabaseHas('tickets', [
        'id' => $ticket->id,
        'title' => $ticket->title,
        'status' => TicketStatus::NOT_STARTED->value,
    ]);
    Notification::assertNothingSent();
});

test('the project statistics page shows the description and counts tickets by state', function (): void {
    $project = Project::factory()->create(['description' => 'Track the next release.']);

    foreach (TicketStatus::cases() as $status) {
        Ticket::factory()->for($project)->create([
            'author_id' => $project->owner_id,
            'status' => $status,
        ]);
    }

    Ticket::factory()->create();

    $this->actingAs($project->owner)
        ->get(route('project.show', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/project/show')
            ->where('project.description', 'Track the next release.')
            ->where('statistics.total', 3)
            ->where('statistics.open', 2)
            ->where('statistics.completed', 1)
            ->missing('tickets'));
});

test('project statistics count completed tickets by their resolution date in each calendar period', function (): void {
    $this->travelTo('2026-10-02 12:00:00');
    $project = Project::factory()->create();

    foreach ([
        '2026-09-27 23:59:59',
        '2026-09-28 00:00:00',
        '2026-10-01 00:00:00',
        '2026-10-05 00:00:00',
        '2026-10-06 00:00:00',
        '2026-11-01 00:00:00',
        null,
    ] as $resolvedAt) {
        Ticket::factory()->for($project)->create([
            'status' => TicketStatus::COMPLETED,
            'resolved_at' => $resolvedAt,
        ]);
    }

    Ticket::factory()->for($project)->create([
        'status' => TicketStatus::IN_PROGRESS,
        'resolved_at' => '2026-10-01 00:00:00',
    ]);

    $this->actingAs($project->owner)
        ->get(route('project.show', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('statistics.closed_this_week', 2)
            ->where('statistics.closed_this_month', 3));
});

test('a non-member cannot view project statistics', function (): void {
    $project = Project::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('project.show', $project))
        ->assertForbidden();
});

test('the project tickets page includes ticket details for the ticket modal', function (): void {
    $project = Project::factory()->create();
    $ticket = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
        'assignee_id' => $project->owner_id,
        'title' => 'Review the ticket list',
        'description' => 'Details visible in the ticket modal.',
    ]);

    $this->actingAs($project->owner)
        ->get(route('ticket.index', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/project/tickets')
            ->where('tickets.data.0.id', $ticket->id)
            ->where('tickets.data.0.title', 'Review the ticket list')
            ->where('tickets.data.0.description', 'Details visible in the ticket modal.')
            ->where('tickets.data.0.status', TicketStatus::NOT_STARTED->value)
            ->where('tickets.data.0.canDelete', true)
            ->where('tickets.data.0.assignee.name', $project->owner->name));
});

test('a ticket page link opens the requested ticket on its current page', function (): void {
    $project = Project::factory()->create();

    Ticket::factory()->count(10)->for($project)->create([
        'author_id' => $project->owner_id,
        'created_at' => '2026-01-02 12:00:00',
    ]);

    $ticket = Ticket::factory()->for($project)->create([
        'author_id' => $project->owner_id,
        'title' => 'Ticket on the second page',
        'created_at' => '2026-01-01 12:00:00',
    ]);

    $this->actingAs($project->owner)
        ->get(route('ticket.index', [
            'project' => $project,
            'page' => 2,
            'openTicket' => $ticket->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/project/tickets')
            ->where('tickets.current_page', 2)
            ->where('tickets.data.0.id', $ticket->id)
            ->where('openTicketId', $ticket->id));
});

test('a stale ticket page link redirects to the ticket detail page', function (): void {
    $project = Project::factory()->create();
    $ticket = Ticket::factory()->for($project)->create([
        'author_id' => $project->owner_id,
        'created_at' => '2026-01-01 12:00:00',
    ]);

    Ticket::factory()->count(20)->for($project)->create([
        'author_id' => $project->owner_id,
        'created_at' => '2026-01-02 12:00:00',
    ]);

    $this->actingAs($project->owner)
        ->get(route('ticket.index', [
            'project' => $project,
            'page' => 2,
            'openTicket' => $ticket->id,
        ]))
        ->assertRedirect(route('ticket.show', [
            'project' => $project,
            'ticket' => $ticket->id,
        ]));

    $this->get(route('ticket.show', [
        'project' => $project,
        'ticket' => $ticket->id,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/project/ticket')
            ->where('ticket.id', $ticket->id)
            ->where('ticket.title', $ticket->title));
});

test('a project member can view a ticket detail page', function (): void {
    $project = Project::factory()->create();
    $ticket = Ticket::factory()->for($project)->create([
        'author_id' => $project->owner_id,
        'title' => 'Ticket detail page',
        'description' => 'The ticket should be shown outside the modal.',
    ]);

    $this->actingAs($project->owner)
        ->get(route('ticket.show', [$project, $ticket]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/project/ticket')
            ->where('ticket.title', 'Ticket detail page')
            ->where('ticket.canDelete', true)
            ->where('ticket.description', 'The ticket should be shown outside the modal.'));
});

test('ticket delete capabilities match the policy on list and detail pages', function (): void {
    $project = Project::factory()->create();
    $author = User::factory()->create();
    $member = User::factory()->create();
    $project->addMember($author->id);
    $project->addMember($member->id);
    $ticket = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $author->id,
    ]);

    foreach ([
        [$project->owner, true],
        [$author, true],
        [$member, false],
    ] as [$user, $canDelete]) {
        $this->actingAs($user)
            ->get(route('ticket.index', $project))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tickets.data.0.canDelete', $canDelete));

        $this->actingAs($user)
            ->get(route('ticket.show', [$project, $ticket]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('ticket.canDelete', $canDelete));
    }
});

test('a non-member cannot view a ticket detail page', function (): void {
    $project = Project::factory()->create();
    $ticket = Ticket::factory()->for($project)->create([
        'author_id' => $project->owner_id,
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('ticket.show', [$project, $ticket]))
        ->assertForbidden();
});

test('project ticket search matches both title and description while respecting other filters', function (): void {
    $project = Project::factory()->create();
    $titleMatch = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
        'title' => 'The phrase is in this title.',
        'description' => 'No matching phrase here.',
        'status' => TicketStatus::IN_PROGRESS,
    ]);
    $descriptionMatch = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
        'title' => 'Unrelated title',
        'description' => 'The phrase is in this description.',
        'status' => TicketStatus::IN_PROGRESS,
    ]);
    Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
        'title' => 'Also unrelated',
        'description' => 'The phrase is here, but the status does not match.',
        'status' => TicketStatus::COMPLETED,
    ]);

    $this->actingAs($project->owner)
        ->get(route('ticket.index', [
            'project' => $project,
            'search' => 'phrase',
            'status' => TicketStatus::IN_PROGRESS->value,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tickets.total', 2)
            ->where('tickets.data', fn ($data) => $data->pluck('id')->sort()->values()->all() === [
                $titleMatch->id,
                $descriptionMatch->id,
            ]));
});

test('project ticket filters are combined with AND and persisted in pagination URLs', function (): void {
    $project = Project::factory()->create();
    $otherMember = User::factory()->create();
    $project->addMember($otherMember->id);

    $matchingTickets = Ticket::factory()->count(11)->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
        'assignee_id' => $project->owner_id,
        'status' => TicketStatus::IN_PROGRESS,
        'type' => TicketType::BUG,
        'title' => 'Find the combined filter ticket',
    ]);
    Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
        'assignee_id' => $otherMember->id,
        'status' => TicketStatus::IN_PROGRESS,
    ]);
    Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
        'assignee_id' => $project->owner_id,
        'status' => TicketStatus::COMPLETED,
    ]);

    $this->actingAs($project->owner)
        ->get(route('ticket.index', [
            'project' => $project,
            'search' => 'combined filter',
            'status' => TicketStatus::IN_PROGRESS->value,
            'type' => TicketType::BUG->value,
            'assignee_id' => $project->owner_id,
            'page' => 2,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tickets.data.0.id', $matchingTickets->first()->id)
            ->where('tickets.total', 11)
            ->where('tickets.current_page', 2)
            ->where('filters.search', 'combined filter')
            ->where('filters.status', TicketStatus::IN_PROGRESS->value)
            ->where('filters.type', TicketType::BUG->value)
            ->where('filters.assignee_id', (string) $project->owner_id)
            ->where('tickets.links.0.url', fn ($url) => str_contains($url, 'status=in_progress')
                && str_contains($url, 'assignee_id='.$project->owner_id)));
});

test('the project tickets page exposes centralized pagination and field limits', function (): void {
    $project = Project::factory()->create();

    $this->actingAs($project->owner)
        ->get(route('ticket.index', [
            'project' => $project,
            'per_page' => 25,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('perPageOptions', [10, 25, 50])
            ->where('ticketValidation.titleMaxLength', 255)
            ->where('ticketValidation.descriptionMaxLength', 255)
            ->where('tickets.per_page', 25));
});

test('the project tickets page rejects unsupported pagination sizes', function (): void {
    $project = Project::factory()->create();

    $this->actingAs($project->owner)
        ->get(route('ticket.index', [
            'project' => $project,
            'per_page' => 20,
        ]))
        ->assertSessionHasErrors('per_page');
});

test('the project tickets page rejects a ticket assignee outside the project', function (): void {
    $project = Project::factory()->create();
    $nonMember = User::factory()->create();

    $this->actingAs($project->owner)
        ->get(route('ticket.index', [
            'project' => $project,
            'assignee_id' => $nonMember->id,
        ]))
        ->assertSessionHasErrors('assignee_id');
});

test('a non-member cannot view a project ticket list', function (): void {
    $project = Project::factory()->create();
    $nonMember = User::factory()->create();

    $this->actingAs($nonMember)
        ->get(route('ticket.index', $project))
        ->assertForbidden();
});

test('a ticket author can delete their ticket', function (): void {
    $project = Project::factory()->create();
    $author = User::factory()->create();
    $project->addMember($author->id);
    $ticket = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $author->id,
    ]);

    $this->actingAs($author)
        ->delete(route('ticket.delete', [$project, $ticket]))
        ->assertRedirect();

    $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);
});

test('deleting a ticket from its detail page returns to the project ticket list', function (): void {
    $project = Project::factory()->create();
    $author = User::factory()->create();
    $project->addMember($author->id);
    $ticket = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $author->id,
    ]);

    $this->actingAs($author)
        ->delete(route('ticket.delete', [
            'project' => $project,
            'ticket' => $ticket,
            'returnTo' => 'index',
        ]))
        ->assertRedirect(route('ticket.index', $project));

    $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);
});

test('a project member who is not the author or owner cannot delete a ticket', function (): void {
    $project = Project::factory()->create();
    $member = User::factory()->create();
    $project->addMember($member->id);
    $ticket = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
    ]);

    $this->actingAs($member)
        ->delete(route('ticket.delete', [$project, $ticket]))
        ->assertForbidden();

    $this->assertDatabaseHas('tickets', ['id' => $ticket->id]);
});

test('a ticket cannot be deleted through a different project route', function (): void {
    $project = Project::factory()->create();
    $otherProject = Project::factory()->create();
    $ticket = Ticket::factory()->create([
        'project_id' => $otherProject->id,
        'author_id' => $project->owner_id,
    ]);

    $this->actingAs($project->owner)
        ->delete(route('ticket.delete', [$project, $ticket]))
        ->assertNotFound();

    $this->assertDatabaseHas('tickets', ['id' => $ticket->id]);
});

test('dashboard, list, and detail pages expose the same ticket status', function (): void {
    $project = Project::factory()->create();
    $ticket = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
        'assignee_id' => $project->owner_id,
        'status' => TicketStatus::NOT_STARTED,
    ]);

    $this->actingAs($project->owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('attentionProjects.0.tickets.0.id', $ticket->id)
            ->where('attentionProjects.0.tickets.0.status', TicketStatus::NOT_STARTED->value));

    $this->get(route('ticket.index', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tickets.data.0.id', $ticket->id)
            ->where('tickets.data.0.status', TicketStatus::NOT_STARTED->value));

    $this->get(route('ticket.show', [$project, $ticket]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('ticket.id', $ticket->id)
            ->where('ticket.status', TicketStatus::NOT_STARTED->value));
});
