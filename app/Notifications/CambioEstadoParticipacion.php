<?php

namespace App\Notifications;

use App\Models\Participacion;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CambioEstadoParticipacion extends Notification
{
    use Queueable;

    public function __construct(
        public Participacion $participacion,
        public string $estadoAnterior,
        public string $estadoNuevo,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Actualización de tu participación')
            ->line('El estado de tu participación cambió.')
            ->line('Estado anterior: '.$this->estadoAnterior)
            ->line('Estado actual: '.$this->estadoNuevo)
            ->action('Consultar seguimiento', route('seguimiento', $this->participacion->codigo_seguimiento));
    }

    public function toArray(object $notifiable): array
    {
        return [];
    }
}
