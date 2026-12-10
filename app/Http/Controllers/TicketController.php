<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Ticket;
use App\Notifications\TicketAssignedNotification;
use App\Notifications\TicketEditedNotification;
use App\Rules\TicketValidationRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function index(Request $request, Project $project): Response|RedirectResponse
    {
        Gate::authorize('belongTo', $project);

        $filters = $request->validate([
            'openTicket' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
            ...TicketValidationRules::filters($project),
            'per_page' => ['nullable', 'integer', Rule::in(TicketValidationRules::perPageOptions())],
        ]);

        $openTicket = isset($filters['openTicket'])
            ? $project->tickets()->whereKey($filters['openTicket'])->firstOrFail()
            : null;

        $tickets = $project->tickets()
            ->select([
                'id',
                'title',
                'description',
                'type',
                'status',
                'project_id',
                'author_id',
                'assignee_id',
                'created_at',
                'updated_at',
                'resolved_at',
            ])
            ->with([
                'author:id,name',
                'assignee:id,name',
                'project:id,owner_id',
            ])
            ->when(
                ($filters['search'] ?? '') !== '',
                fn ($query) => $query->where(function ($query) use ($filters): void {
                    $searchTerm = '%'.$filters['search'].'%';

                    $query->where('title', 'like', $searchTerm)
                        ->orWhere('description', 'like', $searchTerm);
                })
            )
            ->when(
                isset($filters['status']),
                fn ($query) => $query->where('status', $filters['status'])
            )
            ->when(
                isset($filters['type']),
                fn ($query) => $query->where('type', $filters['type'])
            )
            ->when(
                isset($filters['assignee_id']),
                fn ($query) => $query->where('assignee_id', $filters['assignee_id'])
            )
            ->latest()
            ->latest('id')
            ->paginate(
                $filters['per_page'] ?? Ticket::DEFAULT_PER_PAGE,
                ['*'],
                'page',
                $request->integer('page', 1)
            )
            ->appends(Arr::except($filters, ['openTicket']));

        $tickets->through(static function (Ticket $ticket): Ticket {
            $ticket->setAttribute('canDelete', Gate::allows('own', $ticket));
            $ticket->unsetRelation('project');
            $ticket->makeHidden('project_id');

            return $ticket;
        });

        if ($openTicket !== null && ! $tickets->getCollection()->contains('id', $openTicket->id)) {
            return redirect()->route('ticket.show', [
                'project' => $project,
                'ticket' => $openTicket,
            ]);
        }

        return Inertia::render('dashboard/project/tickets', [
            'project' => $project,
            'tickets' => $tickets,
            'members' => $project->members()->get(['users.id', 'users.name']),
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
                'type' => $filters['type'] ?? '',
                'assignee_id' => isset($filters['assignee_id']) ? (string) $filters['assignee_id'] : '',
                'per_page' => (int) ($filters['per_page'] ?? Ticket::DEFAULT_PER_PAGE),
            ],
            'openTicketId' => isset($filters['openTicket']) ? (int) $filters['openTicket'] : null,
            'perPageOptions' => TicketValidationRules::perPageOptions(),
            'ticketValidation' => TicketValidationRules::fieldLimits(),
        ]);
    }

    public function create() {}

    public function store(Request $request, Project $project)
    {
        Gate::authorize('belongTo', $project);

        $validated = $request->validate(TicketValidationRules::ticket($project));

        $ticket = Ticket::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'type' => $validated['type'],
            'status' => TicketStatus::NOT_STARTED,
            'project_id' => $project->id,
            'author_id' => Auth::user()->id,
            'assignee_id' => $validated['assignee_id'] ?? null,
        ]);

        $ticket->notifyAssignee();

        return back()->with('success', 'Ticket created successfully');
    }

    public function show(Project $project, Ticket $ticket): Response
    {
        abort_unless($ticket->project_id === $project->id, 404);
        Gate::authorize('belongTo', $project);

        $ticket->load([
            'author:id,name',
            'assignee:id,name',
            'project:id,owner_id',
        ]);
        $ticket->setAttribute('canDelete', Gate::allows('own', $ticket));
        $ticket->unsetRelation('project');

        return Inertia::render('dashboard/project/ticket', [
            'project' => $project,
            'ticket' => $ticket,
            'members' => $project->members()->get(['users.id', 'users.name']),
            'ticketValidation' => TicketValidationRules::fieldLimits(),
        ]);
    }

    public function edit(Ticket $ticket) {}

    public function update(Request $request, Project $project, Ticket $ticket)
    {
        abort_unless($ticket->project_id === $project->id, 404);
        Gate::authorize('belongTo', $project);

        $validated = $request->validate([
            ...TicketValidationRules::ticket($project),
            'status' => ['required', Rule::enum(TicketStatus::class)],
        ]);

        $previousAssigneeId = $ticket->assignee_id === null ? null : (int) $ticket->assignee_id;
        $previousAssignee = $ticket->assignee;
        $newAssigneeId = array_key_exists('assignee_id', $validated)
            ? ($validated['assignee_id'] === null ? null : (int) $validated['assignee_id'])
            : $previousAssigneeId;
        $assigneeChanged = $previousAssigneeId !== $newAssigneeId;

        $validated['resolved_at'] = $validated['status'] === TicketStatus::COMPLETED->value
            ? now()
            : null;

        $ticket->update($validated);
        $ticket->unsetRelation('assignee');

        $editedNotification = new TicketEditedNotification($ticket);
        $notificationRecipients = [];

        if ($ticket->author_id !== Auth::id() && $ticket->author_id !== $newAssigneeId) {
            $notificationRecipients[$ticket->author_id] = [$ticket->author, $editedNotification];
        }

        if ($assigneeChanged && $previousAssignee !== null && $previousAssigneeId !== Auth::id()) {
            $notificationRecipients[$previousAssigneeId] = [$previousAssignee, $editedNotification];
        }

        if ($newAssigneeId !== null && $newAssigneeId !== Auth::id()) {
            $notificationRecipients[$newAssigneeId] = [
                $ticket->assignee,
                $assigneeChanged ? new TicketAssignedNotification($ticket) : $editedNotification,
            ];
        }

        foreach ($notificationRecipients as [$recipient, $notification]) {
            $recipient->notify($notification);
        }

        return back()->with('success', 'Ticket updated successfully');
    }

    public function destroy(Request $request, Project $project, Ticket $ticket): RedirectResponse
    {
        abort_unless($ticket->project_id === $project->id, 404);
        Gate::authorize('belongTo', $project);
        Gate::authorize('own', $ticket);

        $ticket->delete();

        if ($request->query('returnTo') === 'index') {
            return redirect()->route('ticket.index', $project)->with('success', 'Ticket deleted successfully');
        }

        return back()->with('success', 'Ticket deleted successfully');
    }
}
