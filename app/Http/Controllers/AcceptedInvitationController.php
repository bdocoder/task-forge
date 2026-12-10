<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Response;

class AcceptedInvitationController extends Controller
{
    public function show(Request $request, Invitation $invitation): Response|RedirectResponse
    {
        if ($invalidInvitationResponse = $this->invalidInvitationResponse($request, $invitation)) {
            return $invalidInvitationResponse;
        }

        return inertia('dashboard/project/invitation/accept', ['invitation' => $invitation]);
    }

    public function update(Request $request, Invitation $invitation): RedirectResponse
    {
        if ($invalidInvitationResponse = $this->invalidInvitationResponse($request, $invitation)) {
            return $invalidInvitationResponse;
        }

        if (Auth::check() && (int) Auth::id() !== (int) $invitation->user_id) {
            return to_route('home')->with('error', 'This invitation belongs to another user!');
        }

        if (! Auth::check()) {
            Auth::login($invitation->user);
        }

        $invitation->update([
            'valid' => false,
        ]);

        $invitation->project->addMember($invitation->user_id);

        return to_route('project.show', $invitation->project_id)->with('success', "You are now a member of the {$invitation->project->title} project!");
    }

    private function invalidInvitationResponse(Request $request, Invitation $invitation): ?RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            return to_route('home')->with('error', 'Invalid invitation link!');
        }

        if ($invitation->isExpired()) {
            return to_route('home')->with('error', 'The invitation has expired!');
        }

        return null;
    }
}
