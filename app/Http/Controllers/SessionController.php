<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Rules\UserValidationRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function create()
    {
        return inertia('auth/login');
    }

    public function store()
    {
        $credentials = request()->validate([
            'email' => ['required', ...UserValidationRules::email()],
            'password' => ['required', ...UserValidationRules::password()],
        ]);

        if (! Auth::attempt($credentials)) {
            if (! User::where('email', $credentials['email'])->exists()) {
                throw ValidationException::withMessages([
                    'email' => ['The provided email does not exist.'],
                ]);
            }

            throw ValidationException::withMessages([
                'password' => ['Incorrect password'],
            ]);
        }

        return redirect()->intended(route('dashboard'));
    }

    public function quickLogin(): RedirectResponse
    {
        $project = DB::transaction(function (): Project {
            $suffix = Str::lower(Str::random(10));
            $user = User::create([
                'name' => 'Anonymous User',
                'email' => sprintf('anonymous-%s@%s', $suffix, User::TEMPORARY_EMAIL_DOMAIN),
                'password' => 'password',
            ]);

            Auth::login($user);

            $project = Project::create([
                'title' => 'Website Launch',
                'description' => 'A practical workspace for planning and tracking the upcoming website launch.',
                'owner_id' => $user->id,
            ]);
            $project->addMember($user->id);

            $tickets = [
                [
                    'title' => 'Review the homepage copy',
                    'description' => 'Check the headline, feature summaries, and calls to action for clarity.',
                    'type' => TicketType::FEATURE,
                    'status' => TicketStatus::IN_PROGRESS,
                ],
                [
                    'title' => 'Fix mobile navigation overflow',
                    'description' => 'The menu overlaps the content at narrow viewport widths.',
                    'type' => TicketType::BUG,
                    'status' => TicketStatus::NOT_STARTED,
                ],
                [
                    'title' => 'Set up analytics events',
                    'description' => 'Track signup, demo, and contact-form conversion events.',
                    'type' => TicketType::FEATURE,
                    'status' => TicketStatus::NOT_STARTED,
                ],
                [
                    'title' => 'Improve image loading',
                    'description' => 'Add responsive image sizes and lazy loading for below-the-fold media.',
                    'type' => TicketType::REFACTOR,
                    'status' => TicketStatus::COMPLETED,
                    'resolved_at' => now(),
                ],
            ];

            foreach ($tickets as $ticket) {
                Ticket::create([
                    ...$ticket,
                    'project_id' => $project->id,
                    'author_id' => $user->id,
                    'assignee_id' => $user->id,
                ]);
            }

            return $project;
        });

        return to_route('project.show', $project);
    }

    public function destroy()
    {
        Auth::logout();

        return to_route('home');
    }
}
