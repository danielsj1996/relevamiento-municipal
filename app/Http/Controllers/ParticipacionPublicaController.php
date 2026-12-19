<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreParticipacionRequest;
use App\Models\Barrio;
use App\Models\Categoria;
use App\Models\Estado;
use App\Models\Localidad;
use App\Models\Participacion;
use App\Models\User;
use App\Notifications\ConfirmacionParticipacionCiudadano;
use App\Notifications\NuevaParticipacionNotification;
use App\Services\AdjuntoStorageService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ParticipacionPublicaController extends Controller
{
    public function create(): View
    {
        $municipioId = app(TenantContext::class)->tenant()?->municipio_id;

        return view('portal.participar', [
            'categoriaSeleccionada' => old('categoria_id', request()->integer('categoria_id')),
            'localidades' => Localidad::query()
                ->where('activa', true)
                ->when($municipioId !== null, fn ($query) => $query->where(function ($query) use ($municipioId): void {
                    $query->where('municipio_id', $municipioId)->orWhereNull('municipio_id');
                }))
                ->with([
                    'barrios' => fn ($query) => $query->where('activo', true)->orderBy('nombre'),
                ])
                ->orderBy('nombre')
                ->get(),
            'categorias' => Categoria::where('activa', true)->orderBy('nombre')->get(),
        ]);
    }

    public function barrios(Request $request): JsonResponse
    {
        $localidadId = $request->integer('localidad_id');
        $municipioId = app(TenantContext::class)->tenant()?->municipio_id;

        $barrios = Barrio::where('localidad_id', $localidadId)
            ->where('activo', true)
            ->whereHas('localidad', fn ($query) => $query
                ->when($municipioId !== null, fn ($query) => $query->where(function ($query) use ($municipioId): void {
                    $query->where('municipio_id', $municipioId)->orWhereNull('municipio_id');
                })))
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        return response()->json($barrios);
    }

    public function store(StoreParticipacionRequest $request, AdjuntoStorageService $adjuntoStorage): RedirectResponse
    {
        $cacheKey = 'participacion:'.$request->validated('huella_envio').':'.$request->ip();
        if (! Cache::add($cacheKey, true, now()->addSeconds(30))) {
            throw ValidationException::withMessages([
                'huella_envio' => 'La participación ya fue registrada o fue enviada varias veces demasiado pronto.',
            ]);
        }

        $barrio = Barrio::with('localidad')
            ->whereKey($request->validated('barrio_id'))
            ->where('activo', true)
            ->firstOrFail();

        if ((int) $barrio->localidad_id !== (int) $request->validated('localidad_id')) {
            throw ValidationException::withMessages([
                'barrio_id' => 'El barrio seleccionado no pertenece a la localidad indicada.',
            ]);
        }

        $estado = Estado::where('nombre', 'Recibido')->firstOrFail();
        $ipHash = hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));

        try {
            $participacion = DB::transaction(function () use ($request, $barrio, $estado, $ipHash, $adjuntoStorage) {
                $participacion = Participacion::create([
                    'modalidad' => $request->validated('modalidad'),
                    'localidad_id' => $request->validated('localidad_id'),
                    'barrio_id' => $barrio->id,
                    'categoria_id' => $request->validated('categoria_id'),
                    'estado_id' => $estado->id,
                    'direccion_referencia' => $request->validated('direccion_referencia'),
                    'latitud' => $request->filled('latitud')
                        ? round((float) $request->validated('latitud'), 3)
                        : null,
                    'longitud' => $request->filled('longitud')
                        ? round((float) $request->validated('longitud'), 3)
                        : null,
                    'ip_hash' => $ipHash,
                    'huella_envio' => $request->validated('huella_envio'),
                    'codigo_seguimiento' => Str::upper(Str::random(12)),
                    'recibida_at' => now(),
                ]);

                $modalidad = $request->validated('modalidad');
                $incluyeProblematica = in_array($modalidad, ['problematica', 'necesidad', 'problematica_y_propuesta'], true);
                $incluyePropuesta = in_array($modalidad, ['propuesta', 'problematica_y_propuesta'], true);

                if ($incluyeProblematica) {
                    $participacion->problematica()->create([
                        'titulo' => $modalidad === 'problematica_y_propuesta'
                            ? $request->validated('titulo')
                            : $request->validated('titulo'),
                        'descripcion' => $request->validated('descripcion_problematica'),
                        'antiguedad' => $request->validated('antiguedad'),
                        'frecuencia' => $request->validated('frecuencia'),
                        'cantidad_personas_afectadas' => $request->validated('cantidad_personas_afectadas'),
                        'nivel_urgencia' => $request->validated('nivel_urgencia'),
                    ]);
                }

                if ($incluyePropuesta) {
                    $participacion->propuesta()->create([
                        'descripcion' => $request->validated('descripcion_propuesta'),
                        'prioridad' => $request->validated('prioridad'),
                        'observaciones' => $request->validated('observaciones_propuesta'),
                    ]);
                }

                if ($request->filled('nombre_apellido') || $request->filled('telefono') || $request->filled('email')) {
                    $participacion->datosContacto()->create([
                        'nombre_apellido' => $request->validated('nombre_apellido'),
                        'telefono' => $request->validated('telefono'),
                        'email' => $request->validated('email'),
                        'consentimiento_otorgado_at' => now(),
                    ]);
                }

                $participacion->historialEstados()->create([
                    'estado_id' => $estado->id,
                    'registrado_at' => now(),
                ]);

                foreach ($request->file('adjuntos', []) as $archivo) {
                    $stored = $adjuntoStorage->storeSanitizedImage($archivo, $participacion->id);
                    $participacion->adjuntos()->create([
                        'nombre_original' => $archivo->getClientOriginalName(),
                        'ruta' => $stored['ruta'],
                        'mime_type' => $stored['mime_type'],
                        'tamano' => $stored['tamano'],
                        'hash_archivo' => $stored['hash_archivo'],
                    ]);
                }

                return $participacion;
            });
        } catch (\Throwable $exception) {
            Cache::forget($cacheKey);
            throw $exception;
        }

        try {
            $administrativos = User::query()
                ->whereIn('role', [User::ROLE_ADMINISTRADOR, User::ROLE_OPERADOR])
                ->get();
            Notification::send($administrativos, new NuevaParticipacionNotification($participacion));

            if ($request->filled('email')) {
                Notification::route('mail', $request->validated('email'))
                    ->notify(new ConfirmacionParticipacionCiudadano($participacion));
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        return redirect()
            ->route('participar')
            ->with('participacion_recibida', 'Tu participación fue registrada correctamente.')
            ->with('codigo_seguimiento', $participacion->codigo_seguimiento);
    }

    public function consultarSeguimiento(): View
    {
        return view('portal.consultar-seguimiento');
    }

    public function buscarSeguimiento(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'codigo_seguimiento' => ['required', 'string', 'size:12'],
        ]);

        $codigo = Str::upper(trim($datos['codigo_seguimiento']));

        abort_unless(
            Participacion::where('codigo_seguimiento', $codigo)->exists(),
            404,
        );

        return redirect()->route('seguimiento', $codigo);
    }

    public function seguimiento(string $codigo): View
    {
        $participacion = Participacion::query()
            ->with([
                'estado',
                'historialEstados' => fn ($query) => $query->orderByDesc('registrado_at'),
                'historialEstados.estado',
                'localidad',
                'barrio',
                'categoria',
                'problematica',
                'propuesta',
            ])
            ->where('codigo_seguimiento', $codigo)
            ->firstOrFail();

        return view('portal.seguimiento', ['participacion' => $participacion]);
    }
}
