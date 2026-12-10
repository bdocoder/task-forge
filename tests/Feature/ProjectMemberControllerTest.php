<?php

use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\MemberRemovedNotification;
use Illuminate\Support\Facades\Notification;

it('lists project members with pivot join dates and removal permission', function (): void {
    $project = Project::factory()->create();
    $member = User::factory()->create();
    $project->addMember($member->id);
    $project->members()->updateExistingPivot($member->id, [
        'created_at' => '2025-03-04 12:00:00',
    ]);

    $this->actingAs($project->owner)
        ->getJson(route('project.members.index', $project))
        ->assertOk()
        ->assertJsonPath('canRemove', true)
        ->assertJsonCount(2, 'members')
        ->assertJsonFragment([
            'id' => $member->id,
            'name' => $member->name,
            'email' => $member->email,
            'joinedAt' => '2025-03-04T12:00:00.000000Z',
        ]);
});

it('marks members as unable to remove project members', function (): void {
    $project = Project::factory()->create();
    $member = User::factory()->create();
    $project->addMember($member->id);

    $this->actingAs($member)
        ->getJson(route('project.members.index', $project))
        ->assertOk()
        ->assertJsonPath('canRemove', false);
});

it('does not expose project members to non-members', function (): void {
    $project = Project::factory()->create();
    $nonMember = User::factory()->create();

    $this->actingAs($nonMember)
        ->getJson(route('project.members.index', $project))
        ->assertForbidden();
});

it('requires authentication to list project members', function (): void {
    $project = Project::factory()->create();

    $this->getJson(route('project.members.index', $project))
        ->assertUnauthorized();
});

it('does not allow a member to remove project members', function (): void {
    $project = Project::factory()->create();
    $member = User::factory()->create();
    $otherMember = User::factory()->create();
    $project->addMember($member->id);
    $project->addMember($otherMember->id);

    $this->actingAs($member)
        ->delete(route('project.members.destroy', [$project, $otherMember]))
        ->assertForbidden();

    $this->assertDatabaseHas('project_members', [
        'project_id' => $project->id,
        'user_id' => $otherMember->id,
    ]);
});

it('does not allow the owner to remove themselves from the project', function (): void {
    $project = Project::factory()->create();

    Notification::fake();

    $this->actingAs($project->owner)
        ->delete(route('project.members.destroy', [$project, $project->owner]))
        ->assertRedirect()
        ->assertSessionHas('error', 'The project owner cannot be removed from the project.');

    $this->assertModelExists($project);
    $this->assertDatabaseHas('project_members', [
        'project_id' => $project->id,
        'user_id' => $project->owner_id,
    ]);
    Notification::assertNothingSent();
});

it('removes only the selected project member pivot for the owner', function (): void {
    $project = Project::factory()->create();
    $member = User::factory()->create();
    $otherMember = User::factory()->create();
    $project->addMember($member->id);
    $project->addMember($otherMember->id);

    Notification::fake();

    $this->actingAs($project->owner)
        ->delete(route('project.members.destroy', [$project, $member]))
        ->assertRedirect()
        ->assertSessionHas('success', "{$member->name} was removed from the project.");

    $this->assertModelExists($project);
    $this->assertModelExists($member);
    $this->assertDatabaseMissing('project_members', [
        'project_id' => $project->id,
        'user_id' => $member->id,
    ]);
    $this->assertDatabaseHas('project_members', [
        'project_id' => $project->id,
        'user_id' => $otherMember->id,
    ]);
    Notification::assertSentToTimes($member, MemberRemovedNotification::class, 1);

    $this->getJson(route('project.members.index', $project))
        ->assertOk()
        ->assertJsonPath('canRemove', true)
        ->assertJsonCount(2, 'members');
});

it('clears the removed member from tickets in that project only', function (): void {
    $project = Project::factory()->create();
    $member = User::factory()->create();
    $project->addMember($member->id);

    $ticket = Ticket::factory()->for($project)->create([
        'assignee_id' => $member->id,
    ]);
    $anotherTicket = Ticket::factory()->for($project)->create([
        'assignee_id' => $member->id,
    ]);
    $otherProject = Project::factory()->create();
    $otherProjectTicket = Ticket::factory()->for($otherProject)->create([
        'assignee_id' => $member->id,
    ]);

    Notification::fake();

    $this->actingAs($project->owner)
        ->delete(route('project.members.destroy', [$project, $member]))
        ->assertRedirect();

    $this->assertDatabaseHas('tickets', [
        'id' => $ticket->id,
        'assignee_id' => null,
    ]);
    $this->assertDatabaseHas('tickets', [
        'id' => $anotherTicket->id,
        'assignee_id' => null,
    ]);
    $this->assertDatabaseHas('tickets', [
        'id' => $otherProjectTicket->id,
        'assignee_id' => $member->id,
    ]);
    Notification::assertSentToTimes($member, MemberRemovedNotification::class, 1);
});

it('preserves tickets authored by a member when removing them', function (): void {
    $project = Project::factory()->create();
    $member = User::factory()->create();
    $project->addMember($member->id);
    $ticket = Ticket::factory()->for($project)->create([
        'author_id' => $member->id,
        'assignee_id' => $member->id,
    ]);

    Notification::fake();

    $this->actingAs($project->owner)
        ->delete(route('project.members.destroy', [$project, $member]))
        ->assertRedirect();

    $this->assertModelExists($ticket);
    $this->assertDatabaseHas('tickets', [
        'id' => $ticket->id,
        'author_id' => $member->id,
        'assignee_id' => null,
    ]);
    Notification::assertSentToTimes($member, MemberRemovedNotification::class, 1);
});

it('does not remove a user who is not a project member', function (): void {
    $project = Project::factory()->create();
    $nonMember = User::factory()->create();

    Notification::fake();

    $this->actingAs($project->owner)
        ->deleteJson(route('project.members.destroy', [$project, $nonMember]))
        ->assertNotFound();

    $this->assertModelExists($project);
    $this->assertModelExists($nonMember);
    Notification::assertNothingSent();
});
