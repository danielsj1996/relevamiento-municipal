<?php

namespace App\Notifications;

use App\Models\Participacion;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ConfirmacionParticipacionCiudadano extends Notification
{
    use Queueable;

    public function __construct(public Participacion $participacion) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $codigo = $this->participacion->codigo_seguimiento;
        $urlSeguimiento = route('seguimiento', $codigo);

        return (new MailMessage)
            ->subject('Confirmación de participación vecinal - Código '.$codigo)
            ->greeting('¡Gracias por participar!')
            ->line('Tu participación vecinal fue registrada correctamente.')
            ->line('Tu código privado de seguimiento es: **'.$codigo.'**')
            ->action('Consultar estado de mi participación', $urlSeguimiento)
            ->line('Conservá este código para consultar avances sin exponer tus datos personales.');
    }

    public function toArray(object $notifiable): array
    {
        return [];
    }
}
