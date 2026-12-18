<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Zmiana hasła – '.config('app.name'))
            ->line('Otrzymaliśmy prośbę o zmianę hasła do Twojego konta.')
            ->action('Ustaw nowe hasło', route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]))
            ->line('Link jest jednorazowy i ważny 30 minut. Po zmianie hasła wszystkie sesje zostaną wylogowane.')
            ->line('Jeśli to nie Ty, zignoruj tę wiadomość.');
    }
}
