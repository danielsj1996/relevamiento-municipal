<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Mapa territorial</h2>
            <p class="mt-1 text-sm text-gray-500">Ubicaciones aproximadas agrupadas de las problemáticas recibidas.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
                El mapa es privado para el equipo administrativo. Los puntos se aproximan y agrupan; no se muestran direcciones ni datos personales. Solo aparecen participaciones que incluyeron una ubicación en el mapa.
            </div>

            <form method="GET" action="{{ route('admin.mapa') }}" class="rounded-lg bg-white p-4 shadow">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <label class="text-sm" for="map-localidad-id">
                        Localidad
                        <select class="mt-1 w-full rounded border-gray-300" id="map-localidad-id" name="localidad_id" data-neighborhood-filter="map-barrio-id">
                            <option value="">Todas</option>
                            @foreach($localidades as $localidad)
                                <option value="{{ $localidad->id }}" @selected(($filters['localidad_id'] ?? '') == $localidad->id)>{{ $localidad->nombre }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm" for="map-barrio-id">
                        Barrio
                        <select class="mt-1 w-full rounded border-gray-300" id="map-barrio-id" name="barrio_id">
                            <option value="">Todos</option>
                            @foreach($barrios as $barrio)
                                <option value="{{ $barrio->id }}" data-localidad-id="{{ $barrio->localidad_id }}" @selected(($filters['barrio_id'] ?? '') == $barrio->id)>{{ $barrio->nombre }}</option>
                            @endforeach
                        </select>
                        @error('barrio_id')<span class="mt-1 block text-sm text-red-600" role="alert">{{ $message }}</span>@enderror
                    </label>
                    <label class="text-sm" for="map-categoria-id">
                        Categoría
                        <select class="mt-1 w-full rounded border-gray-300" id="map-categoria-id" name="categoria_id">
                            <option value="">Todas</option>
                            @foreach($categorias as $categoria)
                                <option value="{{ $categoria->id }}" @selected(($filters['categoria_id'] ?? '') == $categoria->id)>{{ $categoria->nombre }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <div class="mt-4 flex gap-2">
                    <button class="rounded bg-blue-700 px-4 py-2 text-white" type="submit">Aplicar filtros</button>
                    <a class="rounded bg-gray-100 px-4 py-2 text-gray-700" href="{{ route('admin.mapa') }}">Limpiar</a>
                </div>
            </form>

            <section class="rounded-lg bg-white p-4 shadow">
                <div id="participation-map" class="location-map admin-map" role="application" aria-label="Mapa privado de ubicaciones aproximadas"></div>
                <script type="application/json" id="map-points">@json($points)</script>
                @if($points->isEmpty())
                    <p class="mt-3 text-sm text-gray-500">No hay ubicaciones para mostrar con estos filtros. La ubicación es opcional en el formulario vecinal.</p>
                @else
                    <p class="mt-3 text-sm text-gray-500">{{ $points->sum('total') }} participaciones ubicadas, agrupadas en {{ $points->count() }} {{ $points->count() === 1 ? 'punto aproximado' : 'puntos aproximados' }}.</p>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
