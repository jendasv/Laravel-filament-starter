<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountLockedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $minutes,
    ) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Too many failed sign-in attempts'))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('There were too many failed attempts to sign in to your account at :app.', ['app' => config('app.name')]))
            ->line(__('Sign-in for your account is blocked for the next :minutes minutes.', ['minutes' => $this->minutes]))
            ->line(__('If this was not you, consider changing your password and make sure two-factor authentication is enabled.'));
    }
}
