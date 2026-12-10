<?php

use App\Models\Invitation;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('returns the project permissions for its owner', function (): void {
    $project = Project::factory()->create();

    $this->actingAs($project->owner)
        ->getJson(route('project.permissions', $project))
        ->assertOk()
        ->assertExactJson([
            'invite' => true,
            'edit' => true,
            'delete' => true,
        ]);
});

it('returns restricted project permissions for a member', function (): void {
    $project = Project::factory()->create();
    $member = User::factory()->create();
    $project->addMember($member->id);

    $this->actingAs($member)
        ->getJson(route('project.permissions', $project))
        ->assertOk()
        ->assertExactJson([
            'invite' => false,
            'edit' => false,
            'delete' => false,
        ]);
});

it('does not expose project permissions to a non-member', function (): void {
    $project = Project::factory()->create();
    $nonMember = User::factory()->create();

    $this->actingAs($nonMember)
        ->getJson(route('project.permissions', $project))
        ->assertForbidden();
});

it('requires authentication to access project permissions', function (): void {
    $project = Project::factory()->create();

    $this->getJson(route('project.permissions', $project))
        ->assertUnauthorized();
});

it('shares the centralized project field limits with project forms', function (): void {
    $project = Project::factory()->create();

    $this->actingAs($project->owner)
        ->get(route('project.show', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('projectValidation.titleMinLength', 2)
            ->where('projectValidation.titleMaxLength', 64)
            ->where('projectValidation.descriptionMaxLength', 255));
});

it('lets the owner update the project title and clear its description', function (): void {
    $project = Project::factory()->create(['description' => 'Original description']);
    $ticketsUrl = route('ticket.index', $project);

    $this->actingAs($project->owner)
        ->from($ticketsUrl)
        ->patch(route('project.update', $project), [
            'title' => 'Updated project',
            'description' => '',
        ])
        ->assertRedirect($ticketsUrl);

    $this->assertDatabaseHas('projects', [
        'id' => $project->id,
        'title' => 'Updated project',
        'description' => null,
    ]);
});

it('rejects invalid project details', function (): void {
    $project = Project::factory()->create();

    $this->actingAs($project->owner)
        ->patchJson(route('project.update', $project), [
            'title' => '',
            'description' => str_repeat('a', 256),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'description']);
});

it('accepts a 255-character project description', function (): void {
    $project = Project::factory()->create();
    $description = str_repeat('a', 255);

    $this->actingAs($project->owner)
        ->patch(route('project.update', $project), [
            'title' => $project->title,
            'description' => $description,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('projects', [
        'id' => $project->id,
        'description' => $description,
    ]);
});

it('forbids project members from editing project details', function (): void {
    $project = Project::factory()->create();
    $member = User::factory()->create();
    $project->addMember($member->id);

    $this->actingAs($member)
        ->patchJson(route('project.update', $project), ['title' => 'Unauthorized title'])
        ->assertForbidden();
});

it('deletes a project and its project-scoped records for its owner', function (): void {
    $project = Project::factory()->create();
    $ticket = Ticket::factory()->create([
        'project_id' => $project->id,
        'author_id' => $project->owner_id,
    ]);
    $invitation = Invitation::factory()->create([
        'project_id' => $project->id,
    ]);

    $this->actingAs($project->owner)
        ->delete(route('project.destroy', $project))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('success', 'Project deleted successfully.');

    $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    $this->assertDatabaseMissing('project_members', ['project_id' => $project->id]);
    $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);
    $this->assertDatabaseMissing('invitations', ['id' => $invitation->id]);
});

it('does not allow a non-owner to delete a project', function (): void {
    $project = Project::factory()->create();
    $member = User::factory()->create();
    $project->addMember($member->id);

    $this->actingAs($member)
        ->delete(route('project.destroy', $project))
        ->assertForbidden();

    $this->assertDatabaseHas('projects', ['id' => $project->id]);
});

it('requires authentication to delete a project', function (): void {
    $project = Project::factory()->create();

    $this->deleteJson(route('project.destroy', $project))
        ->assertUnauthorized();

    $this->assertDatabaseHas('projects', ['id' => $project->id]);
});

it('opens the project options from its sidebar context menu', function (): void {
    $project = Project::factory()->create();

    $this->actingAs($project->owner);
    visit(route('dashboard'))
        ->rightClick($project->title)
        ->click('@members')
        ->assertSee('Invite other users')
        ->assertSee('Email')
        ->assertSee("{$project->owner->name} (Owner)")
        ->assertNoJavaScriptErrors();
});

it('deletes a project only after confirmation', function (): void {
    $project = Project::factory()->create();

    $this->actingAs($project->owner);
    $page = visit(route('project.show', $project))
        ->click('@project-options')
        ->click('@delete-project')
        ->assertSee("Are you sure you want to delete “{$project->title}”?");

    $this->assertDatabaseHas('projects', ['id' => $project->id]);

    $page->click('@confirm-delete-project')
        ->assertRoute('dashboard')
        ->assertNoJavaScriptErrors();

    $this->assertDatabaseMissing('projects', ['id' => $project->id]);
});

it('shows members and removes one only after confirmation', function (): void {
    $project = Project::factory()->create();
    $member = User::factory()->create();
    $project->addMember($member->id);

    $this->actingAs($project->owner);
    $page = visit(route('project.show', $project))
        ->click('@project-options')
        ->click('@members')
        ->assertSee('Invite other users')
        ->assertSee('Email')
        ->assertSee("{$project->owner->name} (Owner)")
        ->assertSee($member->name)
        ->assertSee($member->email)
        ->assertSee('Joined')
        ->click("@remove-project-member-{$member->id}")
        ->assertSee("Are you sure you want to remove {$member->name} from this project?");

    $this->assertDatabaseHas('project_members', [
        'project_id' => $project->id,
        'user_id' => $member->id,
    ]);

    $page->click('@confirm-remove-project-member')
        ->assertDontSee($member->email)
        ->assertNoJavaScriptErrors();

    $this->assertModelExists($project);
    $this->assertModelExists($member);
    $this->assertDatabaseMissing('project_members', [
        'project_id' => $project->id,
        'user_id' => $member->id,
    ]);
});

it('shows descriptions after creating and editing a project', function (): void {
    $this->actingAs(User::factory()->create());

    visit(route('dashboard'))
        ->click('[aria-label="Create project"]')
        ->fill('input[name="title"]', 'Release planning')
        ->fill('textarea[name="description"]', 'Track the initial release.')
        ->press('Create')
        ->assertSee('Track the initial release.')
        ->click('@project-options')
        ->click('@edit-project')
        ->assertValue('input[name="title"]', 'Release planning')
        ->assertValue('textarea[name="description"]', 'Track the initial release.')
        ->fill('input[name="title"]', 'Release coordination')
        ->fill('textarea[name="description"]', 'Track the revised release.')
        ->press('Save changes')
        ->assertSee('Release coordination')
        ->assertSee('Track the revised release.')
        ->click('Tickets')
        ->assertSee('Track the revised release.')
        ->assertNoJavaScriptErrors();
});
