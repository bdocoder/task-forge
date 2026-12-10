<?php

use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('shows projects with open tickets assigned to the signed-in user', function (): void {
    $user = User::factory()->create();
    $project = Project::factory()->create();
    $project->addMember($user->id);

    Ticket::factory()->for($project)->create([
        'author_id' => $user->id,
        'assignee_id' => $user->id,
        'status' => TicketStatus::NOT_STARTED,
        'title' => 'Review the release checklist',
    ]);
    Ticket::factory()->for($project)->create([
        'author_id' => $user->id,
        'assignee_id' => $user->id,
        'status' => TicketStatus::IN_PROGRESS,
        'title' => 'Update the project notes',
    ]);
    Ticket::factory()->for($project)->create([
        'author_id' => $user->id,
        'assignee_id' => $user->id,
        'status' => TicketStatus::COMPLETED,
    ]);
    Ticket::factory()->for($project)->create([
        'author_id' => $user->id,
        'status' => TicketStatus::NOT_STARTED,
    ]);

    $projectWithoutMyOpenTickets = Project::factory()->create();
    $projectWithoutMyOpenTickets->addMember($user->id);
    Ticket::factory()->for($projectWithoutMyOpenTickets)->create([
        'author_id' => $user->id,
        'assignee_id' => $user->id,
        'status' => TicketStatus::COMPLETED,
    ]);

    $projectNotSharedWithMe = Project::factory()->create();
    Ticket::factory()->for($projectNotSharedWithMe)->create([
        'author_id' => $user->id,
        'assignee_id' => $user->id,
        'status' => TicketStatus::NOT_STARTED,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/index')
            ->where('statistics.projects_needing_attention', 1)
            ->where('statistics.open_tickets', 2)
            ->where('statistics.in_progress_tickets', 1)
            ->where('projects', fn ($projects) => $projects->count() === 2)
            ->where('attentionProjects.0.id', $project->id)
            ->where('attentionProjects.0.my_open_tickets_count', 2)
            ->where('attentionProjects.0.tickets.0.title', 'Update the project notes')
            ->where('attentionProjects.0.tickets.1.title', 'Review the release checklist')
            ->missing('attentionProjects.1'));
});

it('calculates dashboard ticket page numbers using project ticket ordering', function (): void {
    $user = User::factory()->create();
    $project = Project::factory()->create();
    $project->addMember($user->id);

    Ticket::factory()->count(10)->for($project)->create([
        'author_id' => $user->id,
        'assignee_id' => $user->id,
        'status' => TicketStatus::NOT_STARTED,
        'created_at' => '2026-01-02 12:00:00',
        'updated_at' => '2026-01-02 12:00:00',
    ]);

    $ticket = Ticket::factory()->for($project)->create([
        'author_id' => $user->id,
        'assignee_id' => $user->id,
        'status' => TicketStatus::NOT_STARTED,
        'title' => 'Older ticket with recent activity',
        'created_at' => '2026-01-01 12:00:00',
        'updated_at' => '2026-01-03 12:00:00',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('attentionProjects.0.tickets.0.id', $ticket->id)
            ->where('attentionProjects.0.tickets.0.page_number', 2));
});

it('shows an empty dashboard when the user has no open assigned tickets', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/index')
            ->where('statistics.projects_needing_attention', 0)
            ->where('statistics.open_tickets', 0)
            ->where('statistics.in_progress_tickets', 0)
            ->where('attentionProjects', []));
});

it('requires authentication to view the dashboard', function (): void {
    $this->get(route('dashboard'))
        ->assertRedirect(route('login'));
});
