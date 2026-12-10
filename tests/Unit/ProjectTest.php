<?php

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\QueryException;

it('allows project owners to own their projects', function (): void {
    $project = Project::factory()->create();

    expect($project->owner->can('own', $project))->toBeTrue();
});

it('does not allow other users to own a project', function (): void {
    $project = Project::factory()->create();
    $otherUser = User::factory()->create();

    expect($otherUser->can('own', $project))->toBeFalse();
});

it('allows project members to belong to their projects', function (): void {
    $project = Project::factory()->create();
    $member = User::factory()->create();
    $project->addMember($member->id);

    expect($member->can('belongTo', $project))->toBeTrue();
});

it('does not allow non-members to belong to a project', function (): void {
    $project = Project::factory()->create();
    $nonMember = User::factory()->create();

    expect($nonMember->can('belongTo', $project))->toBeFalse();
});

it('scopes membership checks to the project', function (): void {
    $project = Project::factory()->create();
    $otherProject = Project::factory()->create();
    $member = User::factory()->create();
    $project->addMember($member->id);

    expect($project->hasMember($member->id))->toBeTrue()
        ->and($otherProject->hasMember($member->id))->toBeFalse()
        ->and($member->can('belongTo', $otherProject))->toBeFalse();
});

it('does not create duplicate project member pivot rows', function (): void {
    $project = Project::factory()->create();
    $member = User::factory()->create();
    $project->addMember($member->id);

    expect(fn () => $project->addMember($member->id))
        ->toThrow(QueryException::class);

    expect($project->members()->whereKey($member->id)->count())->toBe(1);
});
