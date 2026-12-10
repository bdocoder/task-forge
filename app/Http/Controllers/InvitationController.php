<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Project;
use App\Models\User;
use App\Notifications\UserInvitedNotification;
use App\Rules\UserValidationRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class InvitationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Project $project)
    {
        Gate::authorize('own', $project);

        $request->validate([
            'email' => ['required', ...UserValidationRules::email()],
        ]);

        $user = User::where('email', request('email'))->first();
        if ($user === null) {
            throw ValidationException::withMessages(['email' => 'User with this email does not exist!']);
        }

        $isMember = $project->members->contains($user->id);
        if ($isMember) {
            throw ValidationException::withMessages(['email' => 'The user is already a member of the project']);
        }

        DB::transaction(function () use ($project, $user): void {
            $latestInvitation = Invitation::where('user_id', $user->id)
                ->where('project_id', $project->id)
                ->latest()
                ->first();

            if ($latestInvitation !== null && $latestInvitation->created_at->greaterThan(now()->subMinutes(30))) {
                throw ValidationException::withMessages([
                    'email' => 'An invitation for this user was sent less than 30 minutes ago.',
                ]);
            }

            Invitation::where('user_id', $user->id)
                ->where('project_id', $project->id)
                ->update(['valid' => false, 'active_key' => null]);

            $invitation = Invitation::create([
                'user_id' => $user->id,
                'project_id' => $project->id,
            ]);

            $user->notify((new UserInvitedNotification($invitation))->afterCommit());
        });

        return redirect()->back()->with('success', "The invitation has been sent to {$user->email}");
    }

    public function destroy(Invitation $invitation) {}
}
