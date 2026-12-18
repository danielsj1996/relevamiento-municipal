<?php

namespace App\Notifications;

use App\Models\Estado;
use App\Models\NotificacionEstadoConfiguracion;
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
        public Estado $estadoNuevo,
    ) {}

    public function via(object $notifiable): array
    {
        $configuracion = NotificacionEstadoConfiguracion::firstOrCreate(
            ['estado_id' => $this->estadoNuevo->id],
            NotificacionEstadoConfiguracion::valoresPorDefecto(),
        );

        return $configuracion->correo_habilitado ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $configuracion = NotificacionEstadoConfiguracion::firstOrCreate(
            ['estado_id' => $this->estadoNuevo->id],
            NotificacionEstadoConfiguracion::valoresPorDefecto(),
        );
        $reemplazos = [
            '{{estado_anterior}}' => $this->estadoAnterior,
            '{{estado_nuevo}}' => $this->estadoNuevo->nombre,
            '{{codigo_seguimiento}}' => $this->participacion->codigo_seguimiento,
            '{{url_seguimiento}}' => route('seguimiento', $this->participacion->codigo_seguimiento),
        ];
        $asunto = strtr($configuracion->asunto, $reemplazos);
        $lineas = preg_split('/\R/', strtr($configuracion->mensaje, $reemplazos)) ?: [];
        $correo = (new MailMessage)->subject($asunto);

        foreach ($lineas as $linea) {
            if (trim($linea) !== '') {
                $correo->line($linea);
            }
        }

        return $correo;
    }

    public function toArray(object $notifiable): array
    {
        return [];
    }
}
