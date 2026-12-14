<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Participación #{{ $participacion->id }}</h2>
            <a class="text-blue-700" href="{{ route('admin.participaciones.index') }}">Volver al listado</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if(session('estado_actualizado'))
                <div class="bg-green-100 border border-green-300 text-green-800 px-4 py-3 rounded">{{ session('estado_actualizado') }}</div>
            @endif

            @if($errors->any())
                <div class="bg-red-100 border border-red-300 text-red-800 px-4 py-3 rounded">
                    @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white rounded-lg shadow p-6">
                        <h3 class="font-semibold text-lg mb-4">Datos generales</h3>
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                            <div><dt class="text-gray-500">Fecha de recepción</dt><dd>{{ $participacion->recibida_at->format('d/m/Y H:i') }}</dd></div>
                            <div><dt class="text-gray-500">Modalidad</dt><dd>{{ str_replace('_', ' ', ucfirst($participacion->modalidad)) }}</dd></div>
                            <div><dt class="text-gray-500">Localidad</dt><dd>{{ $participacion->localidad?->nombre }}</dd></div>
                            <div><dt class="text-gray-500">Barrio</dt><dd>{{ $participacion->barrio?->nombre }}</dd></div>
                            <div><dt class="text-gray-500">Categoría</dt><dd>{{ $participacion->categoria?->nombre }}</dd></div>
                            <div><dt class="text-gray-500">Estado</dt><dd class="mt-1"><x-status-badge :status="$participacion->estado?->nombre ?? 'Sin estado'" /></dd></div>
                            <div class="md:col-span-2"><dt class="text-gray-500">Dirección o referencia</dt><dd>{{ $participacion->direccion_referencia ?: 'No indicada' }}</dd></div>
                        </dl>
                    </div>

                    @if($participacion->problematica)
                        <div class="bg-white rounded-lg shadow p-6">
                            <h3 class="font-semibold text-lg mb-4">Problemática</h3>
                            <div class="space-y-3 text-sm">
                                <p><strong>Título:</strong> {{ $participacion->problematica->titulo }}</p>
                                <p class="whitespace-pre-line">{{ $participacion->problematica->descripcion }}</p>
                                <p><strong>Antigüedad:</strong> {{ $participacion->problematica->antiguedad ?: '-' }}</p>
                                <p><strong>Frecuencia:</strong> {{ $participacion->problematica->frecuencia ?: '-' }}</p>
                                <p><strong>Personas afectadas:</strong> {{ $participacion->problematica->cantidad_personas_afectadas ?: '-' }}</p>
                                <p><strong>Urgencia:</strong> {{ $participacion->problematica->nivel_urgencia ?: '-' }}</p>
                            </div>
                        </div>
                    @endif

                    @if($participacion->propuesta)
                        <div class="bg-white rounded-lg shadow p-6">
                            <h3 class="font-semibold text-lg mb-4">Propuesta</h3>
                            <p class="text-sm whitespace-pre-line">{{ $participacion->propuesta->descripcion }}</p>
                            <p class="text-sm mt-3"><strong>Prioridad:</strong> {{ $participacion->propuesta->prioridad ?: '-' }}</p>
                            @if($participacion->propuesta->observaciones)<p class="text-sm mt-2"><strong>Observaciones:</strong> {{ $participacion->propuesta->observaciones }}</p>@endif
                        </div>
                    @endif

                    @if($mostrarContacto && $participacion->datosContacto)
                        <div class="bg-white rounded-lg shadow p-6">
                            <h3 class="font-semibold text-lg mb-4">Datos de contacto</h3>
                            <div class="text-sm space-y-2">
                                <p><strong>Nombre:</strong> {{ $participacion->datosContacto->nombre_apellido ?: '-' }}</p>
                                <p><strong>Teléfono:</strong> {{ $participacion->datosContacto->telefono ?: '-' }}</p>
                                <p><strong>Correo:</strong> {{ $participacion->datosContacto->email ?: '-' }}</p>
                                <p><strong>Consentimiento:</strong> {{ $participacion->datosContacto->consentimiento_otorgado_at?->format('d/m/Y H:i') ?: '-' }}</p>
                            </div>
                        </div>
                    @endif

                    @if($participacion->adjuntos->isNotEmpty())
                        <div class="bg-white rounded-lg shadow p-6">
                            <h3 class="font-semibold text-lg mb-4">Archivos adjuntos</h3>
                            @foreach($participacion->adjuntos as $adjunto)
                                <a class="block text-blue-700 underline" href="{{ route('admin.adjuntos.descargar', $adjunto) }}">{{ $adjunto->nombre_original }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>

                <aside class="space-y-6">
                    <div class="bg-white rounded-lg shadow p-6">
                        <h3 class="font-semibold text-lg mb-4">Estado y seguimiento</h3>
                        <form method="POST" action="{{ route('admin.participaciones.estado', $participacion) }}">
                            @csrf @method('PATCH')
                            <label class="block text-sm font-medium mb-1" for="estado_id">Estado</label>
                            <select class="w-full rounded border-gray-300 mb-3" id="estado_id" name="estado_id">
                                @foreach($estados as $estado)<option value="{{ $estado->id }}" @selected($participacion->estado_id == $estado->id)>{{ $estado->nombre }}</option>@endforeach
                            </select>
                            <label class="block text-sm font-medium mb-1" for="observaciones">Observación del cambio</label>
                            <textarea class="w-full rounded border-gray-300 mb-3" id="observaciones" name="observaciones" rows="3"></textarea>
                            <button class="w-full px-4 py-2 bg-blue-700 text-white rounded" type="submit">Actualizar estado</button>
                        </form>
                    </div>

                    <div class="bg-white rounded-lg shadow p-6">
                        <h3 class="font-semibold text-lg mb-4">Observaciones internas</h3>
                        <form method="POST" action="{{ route('admin.participaciones.observaciones', $participacion) }}">
                            @csrf @method('PATCH')
                            <textarea class="w-full rounded border-gray-300 mb-3" name="observaciones_administrativas" rows="5">{{ old('observaciones_administrativas', $participacion->observaciones_administrativas) }}</textarea>
                            <button class="w-full px-4 py-2 bg-gray-700 text-white rounded" type="submit">Guardar observaciones</button>
                        </form>
                    </div>

                    <div class="bg-white rounded-lg shadow p-6">
                        <h3 class="font-semibold text-lg mb-4">Historial</h3>
                        <div class="space-y-4">
                            @forelse($participacion->historialEstados->sortByDesc('registrado_at') as $historial)
                                <div class="text-sm border-l-2 border-blue-500 pl-3">
                                    <div class="font-medium"><x-status-badge :status="$historial->estado?->nombre ?? 'Sin estado'" /></div>
                                    <div class="text-gray-500">{{ $historial->registrado_at->format('d/m/Y H:i') }} · {{ $historial->usuario?->name ?: 'Sistema' }}</div>
                                    @if($historial->observaciones)<div class="mt-1 whitespace-pre-line">{{ $historial->observaciones }}</div>@endif
                                </div>
                            @empty
                                <p class="text-sm text-gray-500">Sin movimientos registrados.</p>
                            @endforelse
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</x-app-layout>
