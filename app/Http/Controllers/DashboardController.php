<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $assignedOpenTickets = fn (Builder|Relation $query): Builder|Relation => $query
            ->where('assignee_id', $user->id)
            ->whereIn('status', TicketStatus::openValues());

        $attentionProjects = $user->projects()
            ->select(['projects.id', 'projects.title', 'projects.description'])
            ->whereHas('tickets', $assignedOpenTickets)
            ->withCount([
                'tickets as my_open_tickets_count' => $assignedOpenTickets,
                'tickets as my_in_progress_tickets_count' => fn (Builder $query): Builder => $query
                    ->where('assignee_id', $user->id)
                    ->where('status', TicketStatus::IN_PROGRESS->value),
            ])
            ->with([
                'tickets' => fn (Relation $query): Relation => $assignedOpenTickets($query)
                    ->select(['id', 'project_id', 'title', 'status', 'updated_at'])
                    ->latest('updated_at')
                    ->latest('id')
                    ->limit(3),
            ])
            ->orderByDesc('my_open_tickets_count')
            ->orderBy('projects.title')
            ->get();

        $dashboardTickets = $attentionProjects->flatMap(
            fn ($project) => $project->tickets
        );

        if ($dashboardTickets->isNotEmpty()) {
            $rankedSubquery = Ticket::query()
                ->select('id', DB::raw(
                    'ROW_NUMBER() OVER (PARTITION BY project_id ORDER BY created_at DESC, id DESC) AS row_num'
                ));

            $ticketRanks = DB::query()
                ->fromSub($rankedSubquery, 'ranked')
                ->whereIn('id', $dashboardTickets->pluck('id'))
                ->pluck('row_num', 'id');

            $dashboardTickets->each(function (Ticket $ticket) use ($ticketRanks): void {
                $ticket->setAttribute(
                    'page_number',
                    (int) ceil((int) $ticketRanks[$ticket->id] / Ticket::DEFAULT_PER_PAGE)
                );
            });
        }

        return Inertia::render('dashboard/index', [
            'attentionProjects' => $attentionProjects,
            'statistics' => [
                'projects_needing_attention' => $attentionProjects->count(),
                'open_tickets' => (int) $attentionProjects->sum('my_open_tickets_count'),
                'in_progress_tickets' => (int) $attentionProjects->sum('my_in_progress_tickets_count'),
            ],
        ]);
    }
}
