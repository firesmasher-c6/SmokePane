<?php

namespace Pterodactyl\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class SmokepaneTestMail extends Notification
{
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage())
            ->subject('Test email')
            ->greeting('Hello!')
            ->line('This is a test of the email template.')
            ->action('Open the panel', config('app.url'))
            ->line('No action is needed.');
    }
}
