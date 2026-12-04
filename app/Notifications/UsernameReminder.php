<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UsernameReminder extends Notification
{
    use Queueable;

    public function __construct(private readonly string $username)
    {
    }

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
            ->subject('Recuperación de usuario')
            ->greeting('Recuperación de acceso')
            ->line('Recibimos una solicitud para recuperar el usuario de tu cuenta.')
            ->line('Tu usuario es: '.$this->username)
            ->line('Si no solicitaste este mensaje, puedes ignorarlo.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [];
    }
}
