<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailVerificationCode extends Notification
{
    use Queueable;

    private string $code;
    private int $ttlMinutes;

    public function __construct(string $code, int $ttlMinutes = 10)
    {
        $this->code = $code;
        $this->ttlMinutes = $ttlMinutes;
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Email Verification Code')
            ->greeting('Hello!')
            ->line('Your email verification code is:')
            ->line("**{$this->code}**")
            ->line("This code will expire in {$this->ttlMinutes} minutes.")
            ->line('If you did not request this verification, please ignore this email.')
            ->salutation('Thank you for using our application!');
    }
}
