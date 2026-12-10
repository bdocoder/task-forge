<?php

use App\Models\Invitation;
use App\Models\Project;
use App\Models\User;
use App\Notifications\UserInvitedNotification;
use Illuminate\Database\QueryException;

it('sends an invitation', function (): void {
    $project = Project::factory()->create();
    $user = User::factory()->create();

    Notification::fake();

    $this->actingAs($project->owner);
    visit(route('project.show', $project->id))
        ->click('@project-options')
        ->click('@members')
        ->fill('@email', $user->email)
        ->click('@continue')
        ->assertSee("The invitation has been sent to {$user->email}")
        ->assertNoJavaScriptErrors();

    Notification::assertSentTo($user, UserInvitedNotification::class);
});

it('expires existing invitations before sending a new invitation', function (): void {
    $project = Project::factory()->create();
    $user = User::factory()->create();
    $otherProject = Project::factory()->create();
    $existingInvitation = Invitation::factory()->create([
        'user_id' => $user->id,
        'project_id' => $project->id,
        'valid' => true,
        'created_at' => now()->subMinutes(31),
    ]);
    $otherInvitation = Invitation::factory()->create([
        'user_id' => $user->id,
        'project_id' => $otherProject->id,
        'valid' => true,
    ]);

    Notification::fake();

    $this->actingAs($project->owner)
        ->post(route('invitation.store', $project), ['email' => $user->email])
        ->assertRedirect();

    $this->assertDatabaseHas('invitations', [
        'id' => $existingInvitation->id,
        'valid' => false,
    ]);
    $this->assertDatabaseHas('invitations', [
        'id' => $otherInvitation->id,
        'valid' => true,
    ]);
    $this->assertDatabaseHas('invitations', [
        'user_id' => $user->id,
        'project_id' => $project->id,
        'valid' => false,
    ]);
    $this->assertDatabaseHas('invitations', [
        'user_id' => $user->id,
        'project_id' => $project->id,
        'valid' => true,
    ]);
    expect(Invitation::where('user_id', $user->id)
        ->where('project_id', $project->id)
        ->where('valid', true)
        ->count())->toBe(1);

    Notification::assertSentToTimes($user, UserInvitedNotification::class, 1);
});

// The in-memory SQLite test database is process-local, so assert the unique-key invariant directly.
it('prevents a second active invitation for the same project and user', function (): void {
    $project = Project::factory()->create();
    $user = User::factory()->create();

    Notification::fake();

    $this->actingAs($project->owner)
        ->post(route('invitation.store', $project), ['email' => $user->email])
        ->assertRedirect();

    expect(fn () => Invitation::create([
        'user_id' => $user->id,
        'project_id' => $project->id,
    ]))->toThrow(QueryException::class);

    expect(Invitation::where('user_id', $user->id)
        ->where('project_id', $project->id)
        ->where('valid', true)
        ->count())->toBe(1);
    Notification::assertSentToTimes($user, UserInvitedNotification::class, 1);
});

it('rejects sending another invitation within 30 minutes', function (): void {
    $project = Project::factory()->create();
    $user = User::factory()->create();
    $existingInvitation = Invitation::factory()->create([
        'user_id' => $user->id,
        'project_id' => $project->id,
        'valid' => true,
        'created_at' => now()->subMinutes(29),
    ]);

    Notification::fake();

    $this->actingAs($project->owner)
        ->post(route('invitation.store', $project), ['email' => $user->email])
        ->assertSessionHasErrors([
            'email' => 'An invitation for this user was sent less than 30 minutes ago.',
        ]);

    $this->assertDatabaseHas('invitations', [
        'id' => $existingInvitation->id,
        'valid' => true,
    ]);
    expect(Invitation::where('user_id', $user->id)
        ->where('project_id', $project->id)
        ->count())->toBe(1);

    Notification::assertNothingSent();
});

it('rejects non-existing emails', function (): void {
    $project = Project::factory()->create();

    $this->actingAs($project->owner);
    visit(route('project.show', $project->id))
        ->click('@project-options')
        ->click('@members')
        ->fill('@email', 'test@example.com')
        ->click('@continue')
        ->assertSee('User with this email does not exist!')
        ->assertNoJavaScriptErrors();
});

it('rejects sending invitations to members', function (): void {
    $project = Project::factory()->create();
    $user = User::factory()->create();
    $project->addMember($user->id);

    $this->actingAs($project->owner);
    visit(route('project.show', $project->id))
        ->click('@project-options')
        ->click('@members')
        ->fill('@email', $user->email)
        ->click('@continue')
        ->assertSee('The user is already a member of the project')
        ->assertNoJavaScriptErrors();
});

it('accepts an invitation', function (): void {
    $project = Project::factory()->create();
    $user = User::factory()->create();
    $invitation = Invitation::factory()->create([
        'project_id' => $project->id,
        'user_id' => $user->id,
    ]);

    visit($invitation->getSignedLink())
        ->assertRoute('project.show', ['project' => $project->id])
        ->assertSee("You are now a member of the {$project->title} project!");
    $this->assertAuthenticatedAs($user);
});

it('accepts an invitation for the authenticated invitee', function (): void {
    $project = Project::factory()->create();
    $user = User::factory()->create();
    $invitation = Invitation::factory()->create([
        'project_id' => $project->id,
        'user_id' => $user->id,
    ]);

    $this->actingAs($user)
        ->patch($invitation->getSignedLink())
        ->assertRedirect(route('project.show', $project));

    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseHas('invitations', [
        'id' => $invitation->id,
        'valid' => false,
    ]);
    $this->assertDatabaseHas('project_members', [
        'project_id' => $project->id,
        'user_id' => $user->id,
    ]);
});

it('rejects an invitation opened by a different authenticated user', function (): void {
    $project = Project::factory()->create();
    $invitedUser = User::factory()->create();
    $authenticatedUser = User::factory()->create();
    $invitation = Invitation::factory()->create([
        'project_id' => $project->id,
        'user_id' => $invitedUser->id,
    ]);

    $this->actingAs($authenticatedUser)
        ->patch($invitation->getSignedLink())
        ->assertRedirect(route('home'))
        ->assertSessionHas('error', 'This invitation belongs to another user!');

    $this->assertAuthenticatedAs($authenticatedUser);
    $this->assertDatabaseHas('invitations', [
        'id' => $invitation->id,
        'valid' => true,
    ]);
    $this->assertDatabaseMissing('project_members', [
        'project_id' => $project->id,
        'user_id' => $invitedUser->id,
    ]);
});

it('rejects opening or accepting an invitation without a valid signature', function (): void {
    $project = Project::factory()->create();
    $user = User::factory()->create();
    $invitation = Invitation::factory()->create([
        'project_id' => $project->id,
        'user_id' => $user->id,
    ]);

    $this->get(route('invitation.accept', $invitation))
        ->assertRedirect(route('home'))
        ->assertSessionHas('error', 'Invalid invitation link!');

    $this->patch(route('invitation.accept', $invitation))
        ->assertRedirect(route('home'))
        ->assertSessionHas('error', 'Invalid invitation link!');

    $this->assertDatabaseHas('invitations', [
        'id' => $invitation->id,
        'valid' => true,
    ]);
    $this->assertGuest();
});

it('rejects accepting an expired invitation without changing it', function (): void {
    $project = Project::factory()->create();
    $user = User::factory()->create();
    $invitation = Invitation::factory()->create([
        'project_id' => $project->id,
        'user_id' => $user->id,
        'created_at' => now()->subDays(8),
    ]);

    $this->patch($invitation->getSignedLink())
        ->assertRedirect(route('home'))
        ->assertSessionHas('error', 'The invitation has expired!');

    $this->assertGuest();
    $this->assertDatabaseHas('invitations', [
        'id' => $invitation->id,
        'valid' => true,
    ]);
    $this->assertDatabaseMissing('project_members', [
        'project_id' => $project->id,
        'user_id' => $user->id,
    ]);
});

it('rejects opening an expired signed invitation', function (): void {
    $invitation = Invitation::factory()->create([
        'created_at' => now()->subDays(8),
    ]);

    $this->get($invitation->getSignedLink())
        ->assertRedirect(route('home'))
        ->assertSessionHas('error', 'The invitation has expired!');
});

it('includes the invitation lifetime in its notification copy', function (): void {
    $project = Project::factory()->create();
    $user = User::factory()->create();
    $invitation = Invitation::factory()->create([
        'project_id' => $project->id,
        'user_id' => $user->id,
    ]);

    $mail = (new UserInvitedNotification($invitation))->toMail($user);

    expect($mail->outroLines)
        ->toContain('Please know that this invitation will expire in 7 days.');
});

it('rejects accepting an already consumed invitation without duplicating membership', function (): void {
    $project = Project::factory()->create();
    $user = User::factory()->create();
    $invitation = Invitation::factory()->create([
        'project_id' => $project->id,
        'user_id' => $user->id,
    ]);

    $this->patch($invitation->getSignedLink())
        ->assertRedirect(route('project.show', $project));

    $this->patch($invitation->getSignedLink())
        ->assertRedirect(route('home'))
        ->assertSessionHas('error', 'The invitation has expired!');

    $this->assertDatabaseHas('invitations', [
        'id' => $invitation->id,
        'valid' => false,
    ]);
    expect($project->members()->whereKey($user->id)->count())->toBe(1);
});

it('rejects invalid email formats', function (): void {
    $project = Project::factory()->create();

    $this->actingAs($project->owner)
        ->post(route('invitation.store', $project->id), ['email' => 'person'])
        ->assertSessionHasErrors(['email' => 'The email field must be a valid email address.']);
});

it('rejects invitation emails longer than the database column limit', function (): void {
    $project = Project::factory()->create();

    $this->actingAs($project->owner)
        ->post(route('invitation.store', $project), [
            'email' => str_repeat('a', 244).'@example.org',
        ])
        ->assertSessionHasErrors('email');
});

it('rejects sending invitations from non-owners', function (): void {
    $project = Project::factory()->create();
    $member = User::factory()->create();
    $project->addMember($member->id);

    $this
        ->actingAs($member)
        ->post(route('invitation.store', $project->id), ['email' => 'test@example.com'])
        ->assertForbidden();
});
