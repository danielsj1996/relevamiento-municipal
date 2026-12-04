<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barrio;
use App\Models\Categoria;
use App\Models\Localidad;
use App\Models\Participacion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MapaController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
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
            'categoria_id' => ['nullable', 'integer', 'exists:categorias,id'],
        ], [
            'barrio_id.exists' => 'El barrio seleccionado no pertenece a la localidad elegida.',
        ]);

        $participations = Participacion::query()
            ->whereHas('problematica')
            ->whereNotNull('latitud')
            ->whereNotNull('longitud')
            ->when(isset($filters['localidad_id']), fn ($query) => $query->where('participaciones.localidad_id', $filters['localidad_id']))
            ->when(isset($filters['barrio_id']), fn ($query) => $query->where('participaciones.barrio_id', $filters['barrio_id']))
            ->when(isset($filters['categoria_id']), fn ($query) => $query->where('participaciones.categoria_id', $filters['categoria_id']))
            ->get(['latitud', 'longitud']);

        $points = $participations
            ->map(fn (Participacion $participation): array => [
                'lat' => round((float) $participation->latitud, 3),
                'lng' => round((float) $participation->longitud, 3),
            ])
            ->groupBy(fn (array $point): string => number_format($point['lat'], 3, '.', '').','.number_format($point['lng'], 3, '.', ''))
            ->map(fn ($group): array => [
                'lat' => $group->first()['lat'],
                'lng' => $group->first()['lng'],
                'total' => $group->count(),
            ])
            ->values();

        return view('admin.mapa', [
            'filters' => $filters,
            'points' => $points,
            'localidades' => Localidad::orderBy('nombre')->get(),
            'barrios' => Barrio::orderBy('nombre')->get(),
            'categorias' => Categoria::orderBy('nombre')->get(),
        ]);
    }
}
