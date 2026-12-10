<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Project;
use App\Rules\ProjectValidationRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index() {}

    public function create() {}

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $this->validateDetails($request);

        $project = Project::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'owner_id' => Auth::user()->id,
        ]);

        $project->addMember(Auth::user()->id);

        return to_route('project.show', $project->id)->with('success', 'Project created successfully.');
    }

    public function show(Project $project): Response
    {
        Gate::authorize('belongTo', $project);

        $ticketCounts = $project->tickets()
            ->toBase()
            ->selectRaw('status, count(*) as ticket_count')
            ->groupBy('status')
            ->pluck('ticket_count', 'status');

        $totalTickets = (int) $ticketCounts->sum();
        $openTickets = array_sum(array_map(
            static fn (string $status): int => (int) $ticketCounts->get($status, 0),
            TicketStatus::openValues(),
        ));
        $completedTickets = (int) $ticketCounts->get(TicketStatus::COMPLETED->value, 0);

        $now = now()->toImmutable();
        $weekStart = $now->startOfWeek(Carbon::MONDAY);
        $monthStart = $now->startOfMonth();

        $closedTickets = $project->tickets()->where('status', TicketStatus::COMPLETED);

        return Inertia::render('dashboard/project/show', [
            'project' => $project,
            'statistics' => [
                'total' => $totalTickets,
                'open' => $openTickets,
                'completed' => $completedTickets,
                'closed_this_month' => (clone $closedTickets)
                    ->where('resolved_at', '>=', $monthStart)
                    ->where('resolved_at', '<', $monthStart->addMonth())
                    ->count(),
                'closed_this_week' => (clone $closedTickets)
                    ->where('resolved_at', '>=', $weekStart)
                    ->where('resolved_at', '<', $weekStart->addWeek())
                    ->count(),
            ],
        ]);
    }

    public function permissions(Project $project): JsonResponse
    {
        Gate::authorize('belongTo', $project);

        return response()->json($project->getPermissions());
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('own', $project);

        $project->update($this->validateDetails($request));

        return back(fallback: route('project.show', $project))->with('success', 'Project updated successfully.');
    }

    /**
     * @return array{title: string, description?: string|null}
     */
    private function validateDetails(Request $request): array
    {
        return $request->validate(ProjectValidationRules::details());
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('own', $project);

        DB::transaction(function () use ($project): void {
            $project->tickets()->delete();
            $project->invitations()->delete();
            $project->members()->detach();
            $project->delete();
        });

        return to_route('dashboard')->with('success', 'Project deleted successfully.');
    }
}
