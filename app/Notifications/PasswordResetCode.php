<?php
namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetCode extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $code,
        public int $ttlMinutes
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your password reset code')
            ->greeting('Hello!')
            ->line("Use this code to reset your password: {$this->code}")
            ->line("This code expires in {$this->ttlMinutes} minutes.")
            ->line('If you did not request a password reset, no further action is required.');
    }
}
