<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class NotificacionEstadoConfiguracion extends Model
{
    use BelongsToTenant;

    protected $table = 'notificacion_estado_configuraciones';

    protected $fillable = [
        'estado_id',
        'correo_habilitado',
        'asunto',
        'mensaje',
    ];

    protected function casts(): array
    {
        return ['correo_habilitado' => 'boolean'];
    }

    public static function valoresPorDefecto(): array
    {
        return [
            'correo_habilitado' => true,
            'asunto' => 'Actualización de tu participación',
            'mensaje' => "El estado de tu participación cambió.\n\nEstado anterior: {{estado_anterior}}\nEstado actual: {{estado_nuevo}}\n\nCódigo de seguimiento: {{codigo_seguimiento}}\nConsultar seguimiento: {{url_seguimiento}}",
        ];
    }
}
