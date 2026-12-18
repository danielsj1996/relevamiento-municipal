<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Estado;
use App\Models\NotificacionEstadoConfiguracion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NotificacionAdminController extends Controller
{
    public function index(): View
    {
        $estados = Estado::orderBy('orden')->get();

        $configuraciones = $estados->mapWithKeys(function (Estado $estado): array {
            $configuracion = NotificacionEstadoConfiguracion::firstOrCreate(
                ['estado_id' => $estado->id],
                NotificacionEstadoConfiguracion::valoresPorDefecto(),
            );

            return [$estado->id => $configuracion];
        });

        return view('admin.notificaciones.index', compact('estados', 'configuraciones'));
    }

    public function actualizarConfiguracion(Request $request): RedirectResponse
    {
        $estadoIds = Estado::orderBy('id')->pluck('id')->map(fn ($id) => (string) $id)->all();
        $configuraciones = $request->input('estados', []);
        $idsEnviados = is_array($configuraciones) ? array_map('strval', array_keys($configuraciones)) : [];
        sort($idsEnviados);

        $idsEsperados = $estadoIds;
        sort($idsEsperados);

        if ($idsEnviados !== $idsEsperados) {
            throw ValidationException::withMessages([
                'estados' => 'No se recibieron las preferencias para todos los estados disponibles.',
            ]);
        }

        $datos = $request->validate([
            'estados' => ['required', 'array'],
            'estados.*.correo_habilitado' => ['required', 'boolean'],
            'estados.*.asunto' => ['required', 'string', 'max:200'],
            'estados.*.mensaje' => ['required', 'string', 'max:4000'],
        ]);

        DB::transaction(function () use ($datos): void {
            foreach ($datos['estados'] as $estadoId => $configuracion) {
                NotificacionEstadoConfiguracion::updateOrCreate(
                    ['estado_id' => $estadoId],
                    $configuracion,
                );
            }
        });

        return redirect()
            ->route('admin.notificaciones.configuracion')
            ->with('configuracion_guardada', 'Las preferencias de correo fueron actualizadas.');
    }

    public function marcarLeida(Request $request, string $notification): RedirectResponse
    {
        $registro = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $registro->markAsRead();

        return back()->with('notificacion_actualizada', 'La notificación fue marcada como leída.');
    }

    public function marcarTodasLeidas(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('notificacion_actualizada', 'Todas las notificaciones fueron marcadas como leídas.');
    }

    public function bandeja(Request $request): View
    {
        return view('admin.notificaciones.bandeja', [
            'notificaciones' => $request->user()
                ->notifications()
                ->latest()
                ->paginate(20),
        ]);
    }
}
