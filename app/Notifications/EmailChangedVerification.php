<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class EmailChangedVerification extends Notification
{
    public function via(object $_notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(config('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ],
        );

        return (new MailMessage)
            ->subject('Verify your new email address')
            ->line('Your account email address was changed.')
            ->line('Confirm that you can receive email at this address by clicking the button below.')
            ->action('Verify new email address', $verificationUrl)
            ->line('If you did not make this change, please secure your account.');
    }
}
