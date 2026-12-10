<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Ticket $ticket) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->line("You have been assigned a ticket: {$this->ticket->title}")
            ->action('View the ticket', route('ticket.show', [
                'project' => $this->ticket->project_id,
                'ticket' => $this->ticket->id,
            ]));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->ticket->title,
            'message' => 'You have been assigned a ticket.',
            'ticket_id' => $this->ticket->id,
            'project_id' => $this->ticket->project_id,
        ];
    }
}
