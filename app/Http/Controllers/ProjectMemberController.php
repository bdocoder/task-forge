<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Notifications\MemberRemovedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ProjectMemberController extends Controller
{
    public function index(Project $project): JsonResponse
    {
        Gate::authorize('belongTo', $project);

        return response()->json($this->membersResponse($project));
    }

    public function destroy(Project $project, User $user): RedirectResponse
    {
        Gate::authorize('own', $project);

        if ($user->id === $project->owner_id) {
            return back()->with('error', 'The project owner cannot be removed from the project.');
        }

        abort_unless($project->hasMember($user->id), 404);

        DB::transaction(function () use ($project, $user): void {
            $project->members()->detach($user->id);
            $project->tickets()
                ->where('assignee_id', $user->id)
                ->update(['assignee_id' => null]);
        });

        $user->notify(new MemberRemovedNotification($project));

        return back()->with('success', "{$user->name} was removed from the project.");
    }

    /**
     * @return array{members: array<int, array{id: int, name: string, email: string, joinedAt: string}>, canRemove: bool}
     */
    private function membersResponse(Project $project): array
    {
        return [
            'members' => $project->members()->get()->map(static fn (User $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'joinedAt' => $member->pivot->created_at->toISOString(),
            ])->all(),
            'canRemove' => Gate::allows('own', $project),
        ];
    }
}
