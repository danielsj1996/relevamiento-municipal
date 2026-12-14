<?php

namespace App\Notifications;

use App\Models\Participacion;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NuevaParticipacionNotification extends Notification
{
    use Queueable;

    public function __construct(public Participacion $participacion) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if (config('mail.default') !== 'log') {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Nueva participación vecinal')
            ->line('Se recibió una nueva participación.')
            ->line('Participación #'.$this->participacion->id)
            ->action('Ver en el panel', route('admin.participaciones.show', $this->participacion));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'participacion_id' => $this->participacion->id,
            'tipo' => 'nueva_participacion',
            'mensaje' => 'Nueva participación recibida.',
        ];
    }
}
