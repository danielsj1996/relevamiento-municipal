<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Participaciones vecinales</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="GET" class="bg-white p-4 rounded-lg shadow mb-6">
                <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1" for="buscar">Buscar</label>
                        <input class="w-full rounded border-gray-300" id="buscar" name="buscar" value="{{ request('buscar') }}" placeholder="Código, título, descripción o referencia">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1" for="desde">Desde</label>
                        <input class="w-full rounded border-gray-300" type="date" id="desde" name="desde" value="{{ request('desde') }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1" for="hasta">Hasta</label>
                        <input class="w-full rounded border-gray-300" type="date" id="hasta" name="hasta" value="{{ request('hasta') }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1" for="localidad_id">Localidad</label>
                        <select class="w-full rounded border-gray-300" id="localidad_id" name="localidad_id" data-neighborhood-filter="barrio_id">
                            <option value="">Todas</option>
                            @foreach($localidades as $localidad)<option value="{{ $localidad->id }}" @selected(request('localidad_id') == $localidad->id)>{{ $localidad->nombre }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1" for="barrio_id">Barrio</label>
                        <select class="w-full rounded border-gray-300" id="barrio_id" name="barrio_id">
                            <option value="">Todos</option>
                            @foreach($barrios as $barrio)<option value="{{ $barrio->id }}" data-localidad-id="{{ $barrio->localidad_id }}" @selected(request('barrio_id') == $barrio->id)>{{ $barrio->nombre }}</option>@endforeach
                        </select>
                        @error('barrio_id')<p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1" for="categoria_id">Categoría</label>
                        <select class="w-full rounded border-gray-300" id="categoria_id" name="categoria_id">
                            <option value="">Todas</option>
                            @foreach($categorias as $categoria)<option value="{{ $categoria->id }}" @selected(request('categoria_id') == $categoria->id)>{{ $categoria->nombre }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1" for="modalidad">Tipo</label>
                        <select class="w-full rounded border-gray-300" id="modalidad" name="modalidad">
                            <option value="">Todos</option>
                            @foreach($modalidades as $valor => $nombre)<option value="{{ $valor }}" @selected(request('modalidad') === $valor)>{{ $nombre }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1" for="estado_id">Estado</label>
                        <select class="w-full rounded border-gray-300" id="estado_id" name="estado_id">
                            <option value="">Todos</option>
                            @foreach($estados as $estado)<option value="{{ $estado->id }}" @selected(request('estado_id') == $estado->id)>{{ $estado->nombre }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <div class="mt-4 flex gap-2">
                    <button class="px-4 py-2 bg-blue-700 text-white rounded" type="submit">Filtrar</button>
                    <a class="px-4 py-2 bg-gray-200 text-gray-800 rounded" href="{{ route('admin.participaciones.index') }}">Limpiar</a>
                </div>
            </form>

            <div class="bg-white rounded-lg shadow overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Recibida</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Contenido</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Territorio</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Categoría</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Estado</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($participaciones as $participacion)
                            <tr>
                                <td class="px-4 py-3 text-sm whitespace-nowrap">{{ $participacion->recibida_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <strong>{{ $participacion->problematica?->titulo ?? ucfirst(str_replace('_', ' ', $participacion->modalidad)) }}</strong>
                                    @if($participacion->propuesta)<div class="text-gray-500 text-xs mt-1">Incluye propuesta</div>@endif
                                </td>
                                <td class="px-4 py-3 text-sm">{{ $participacion->localidad?->nombre }}<br><span class="text-gray-500">{{ $participacion->barrio?->nombre }}</span></td>
                                <td class="px-4 py-3 text-sm">{{ $participacion->categoria?->nombre }}</td>
                                <td class="px-4 py-3 text-sm"><x-status-badge :status="$participacion->estado?->nombre ?? 'Sin estado'" /></td>
                                <td class="px-4 py-3 text-right"><a class="text-blue-700 font-medium" href="{{ route('admin.participaciones.show', $participacion) }}">Ver detalle</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No se encontraron participaciones.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $participaciones->links() }}</div>
        </div>
    </div>
</x-app-layout>
