<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserInvitedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(private readonly Invitation $invitation) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("You have been invited to join the project: {$this->invitation->project->title}")
            ->greeting("Hello, {$this->invitation->user->name}")
            ->line("{$this->invitation->project->owner->name} has invited you to join his project.")
            ->action('Accept invitation', $this->invitation->getSignedLink())
            ->line(sprintf(
                'Please know that this invitation will expire in %d days.',
                Invitation::LIFETIME_IN_DAYS,
            ));
    }
}
