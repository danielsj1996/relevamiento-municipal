<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateParticipacionEstadoRequest;
use App\Models\Adjunto;
use App\Models\Barrio;
use App\Models\Categoria;
use App\Models\Estado;
use App\Models\Localidad;
use App\Models\Participacion;
use App\Models\User;
use App\Notifications\CambioEstadoParticipacion;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class ParticipacionAdminController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'localidad_id' => ['nullable', 'integer', 'exists:localidades,id'],
            'barrio_id' => [
                'nullable',
                'integer',
                Rule::exists('barrios', 'id')->where(function ($query) use ($request): void {
                    if ($request->filled('localidad_id') && is_numeric($request->input('localidad_id'))) {
                        $query->where('localidad_id', $request->input('localidad_id'));
                    }
                }),
            ],
        ], [
            'barrio_id.exists' => 'El barrio seleccionado no pertenece a la localidad elegida.',
        ]);

        $participaciones = Participacion::query()
            ->with(['localidad', 'barrio', 'categoria', 'estado', 'problematica', 'propuesta'])
            ->when($request->filled('desde'), fn ($query) => $query->whereDate('recibida_at', '>=', $request->input('desde')))
            ->when($request->filled('hasta'), fn ($query) => $query->whereDate('recibida_at', '<=', $request->input('hasta')))
            ->when($request->filled('localidad_id'), fn ($query) => $query->where('localidad_id', $request->integer('localidad_id')))
            ->when($request->filled('barrio_id'), fn ($query) => $query->where('barrio_id', $request->integer('barrio_id')))
            ->when($request->filled('categoria_id'), fn ($query) => $query->where('categoria_id', $request->integer('categoria_id')))
            ->when($request->filled('modalidad'), fn ($query) => $query->where('modalidad', $request->input('modalidad')))
            ->when($request->filled('estado_id'), fn ($query) => $query->where('estado_id', $request->integer('estado_id')))
            ->when($request->filled('buscar'), function ($query) use ($request) {
                $buscar = $request->input('buscar');
                $query->where(function ($subquery) use ($buscar) {
                    $subquery->where('direccion_referencia', 'like', "%{$buscar}%")
                        ->orWhereHas('problematica', fn ($q) => $q->where('titulo', 'like', "%{$buscar}%")
                            ->orWhere('descripcion', 'like', "%{$buscar}%"))
                        ->orWhereHas('propuesta', fn ($q) => $q->where('descripcion', 'like', "%{$buscar}%"));
                });
            })
            ->latest('recibida_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.participaciones.index', [
            'participaciones' => $participaciones,
            'localidades' => Localidad::orderBy('nombre')->get(),
            'barrios' => Barrio::orderBy('nombre')->get(),
            'categorias' => Categoria::orderBy('nombre')->get(),
            'estados' => Estado::orderBy('orden')->get(),
            'modalidades' => [
                'problematica' => 'Problemática',
                'necesidad' => 'Necesidad',
                'propuesta' => 'Propuesta',
                'problematica_y_propuesta' => 'Problemática y propuesta',
            ],
        ]);
    }

    public function show(Request $request, Participacion $participacion): View
    {
        $relations = [
            'localidad',
            'barrio',
            'categoria',
            'estado',
            'problematica',
            'propuesta',
            'adjuntos',
            'historialEstados.estado',
            'historialEstados.usuario',
        ];
        if ($request->user()->hasRole(User::ROLE_ADMINISTRADOR)) {
            $relations[] = 'datosContacto';
        }
        $participacion->load($relations);

        return view('admin.participaciones.show', [
            'participacion' => $participacion,
            'mostrarContacto' => $request->user()->hasRole(User::ROLE_ADMINISTRADOR),
            'estados' => Estado::orderBy('orden')->get(),
        ]);
    }

    public function actualizarEstado(UpdateParticipacionEstadoRequest $request, Participacion $participacion): RedirectResponse
    {
        $datos = $request->validated();
        $estadoAnteriorNombre = $participacion->estado?->nombre ?? 'Sin estado';
        $estadoAnteriorId = $participacion->estado_id;
        $estadoNuevo = Estado::findOrFail($datos['estado_id']);

        DB::transaction(function () use ($participacion, $datos, $request) {
            $estadoAnterior = $participacion->estado_id;

            if ((int) $estadoAnterior !== (int) $datos['estado_id']) {
                $participacion->update(['estado_id' => $datos['estado_id']]);

                $participacion->historialEstados()->create([
                    'estado_id' => $datos['estado_id'],
                    'usuario_id' => $request->user()->id,
                    'observaciones' => $datos['observaciones'] ?? null,
                    'registrado_at' => now(),
                ]);
            } elseif (!empty($datos['observaciones'])) {
                $participacion->update([
                    'observaciones_administrativas' => trim(
                        ($participacion->observaciones_administrativas ? $participacion->observaciones_administrativas."\n" : '')
                        .$datos['observaciones']
                    ),
                ]);
            }
        });

        if ((int) $estadoAnteriorId !== (int) $datos['estado_id']) {
            $participacion->load('datosContacto');

            if (!$participacion->codigo_seguimiento) {
                do {
                    $codigo = Str::upper(Str::random(12));
                } while (Participacion::where('codigo_seguimiento', $codigo)->exists());

                $participacion->update(['codigo_seguimiento' => $codigo]);
            }

            $email = $participacion->datosContacto?->email;

            if ($email) {
                Notification::route('mail', $email)
                    ->notify(new CambioEstadoParticipacion(
                        $participacion,
                        $estadoAnteriorNombre,
                        $estadoNuevo->nombre,
                    ));
            }
        }

        return redirect()
            ->route('admin.participaciones.show', $participacion)
            ->with('estado_actualizado', 'El seguimiento administrativo fue actualizado.');
    }

    public function actualizarObservaciones(Request $request, Participacion $participacion): RedirectResponse
    {
        $datos = $request->validate([
            'observaciones_administrativas' => ['nullable', 'string', 'max:5000'],
        ]);

        $participacion->update($datos);

        $participacion->historialEstados()->create([
            'estado_id' => $participacion->estado_id,
            'usuario_id' => $request->user()->id,
            'observaciones' => $datos['observaciones_administrativas'] ?? null,
            'registrado_at' => now(),
        ]);

        return redirect()
            ->route('admin.participaciones.show', $participacion)
            ->with('estado_actualizado', 'Las observaciones internas fueron guardadas.');
    }

    public function descargarAdjunto(Adjunto $adjunto): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($adjunto->ruta), 404);

        return Storage::disk('local')->download(
            $adjunto->ruta,
            $adjunto->nombre_original
        );
    }
}
