<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\MemberRemovedNotification;
use App\Notifications\TicketAssignedNotification;
use App\Notifications\TicketEditedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Arr;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $filters = $request->validate([
            'filter' => ['sometimes', 'in:all,unread'],
            'cursor' => ['nullable', 'string'],
        ]);

        $query = $user->notifications();

        if (($filters['filter'] ?? 'all') === 'unread') {
            $query->whereNull('read_at');
        }

        $notifications = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate(
                50,
                ['id', 'type', 'data', 'read_at', 'created_at'],
                'cursor',
                $filters['cursor'] ?? null,
            );

        return response()->json([
            'notifications' => collect($notifications->items())->map(static function (DatabaseNotification $notification): array {
                $data = match ($notification->type) {
                    TicketAssignedNotification::class,
                    TicketEditedNotification::class => Arr::only($notification->data, [
                        'title',
                        'message',
                        'ticket_id',
                        'project_id',
                    ]),
                    MemberRemovedNotification::class => Arr::only($notification->data, [
                        'title',
                        'message',
                        'project_id',
                    ]),
                    default => [],
                };

                return [
                    'id' => $notification->id,
                    'type' => $notification->type,
                    'data' => $data,
                    'read_at' => $notification->read_at?->toISOString(),
                    'created_at' => $notification->created_at?->toISOString(),
                ];
            })->all(),
            'next_cursor' => $notifications->nextCursor()?->encode(),
        ]);
    }

    public function markAsRead(Request $request, string $notification): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->notifications()->findOrFail($notification)->markAsRead();

        return back();
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }

    public function destroy(Request $request, string $notification): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->notifications()->findOrFail($notification)->delete();

        return back();
    }

    public function destroyAll(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->notifications()->delete();

        return back();
    }
}
