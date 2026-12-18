<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Preferencias de correo por estado</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            @if(session('configuracion_guardada'))
                <div class="mb-4 rounded border border-green-200 bg-green-50 p-3 text-green-800" role="status">{{ session('configuracion_guardada') }}</div>
            @endif

            @if($errors->any())
                <div class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-red-800" role="alert">
                    <p class="font-medium">No se pudieron guardar las preferencias.</p>
                    <ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <p class="mb-5 text-sm text-gray-600">Elegí qué cambios de estado generan un correo al vecino. Podés personalizar el asunto y el mensaje. Variables disponibles: <code>@{{estado_anterior}}</code>, <code>@{{estado_nuevo}}</code>, <code>@{{codigo_seguimiento}}</code> y <code>@{{url_seguimiento}}</code>.</p>

            <form method="POST" action="{{ route('admin.notificaciones.configuracion.actualizar') }}" class="space-y-5">
                @csrf
                @method('PATCH')

                @foreach($estados as $estado)
                    @php($configuracion = $configuraciones[$estado->id])
                    @php($correoHabilitado = old('estados.'.$estado->id.'.correo_habilitado', $configuracion->correo_habilitado))
                    @php($asunto = old('estados.'.$estado->id.'.asunto', $configuracion->asunto))
                    @php($mensaje = old('estados.'.$estado->id.'.mensaje', $configuracion->mensaje))
                    <section class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <input type="hidden" name="estados[{{ $estado->id }}][correo_habilitado]" value="0">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h3 class="font-semibold text-gray-900">{{ $estado->nombre }}</h3>
                            <label class="inline-flex items-center gap-2 text-sm">
                                <input class="rounded border-gray-300 text-blue-700" type="checkbox" name="estados[{{ $estado->id }}][correo_habilitado]" value="1" @checked($correoHabilitado)>
                                Enviar correo al vecino al ingresar a este estado
                            </label>
                        </div>

                        <div class="mt-4 grid gap-4">
                            <div>
                                <label class="mb-1 block text-sm font-medium" for="asunto-{{ $estado->id }}">Asunto del correo</label>
                                <input class="w-full rounded-md border-gray-300" id="asunto-{{ $estado->id }}" name="estados[{{ $estado->id }}][asunto]" maxlength="200" required value="{{ $asunto }}">
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium" for="mensaje-{{ $estado->id }}">Mensaje</label>
                                <textarea class="w-full rounded-md border-gray-300" id="mensaje-{{ $estado->id }}" name="estados[{{ $estado->id }}][mensaje]" rows="5" maxlength="4000" required>{{ $mensaje }}</textarea>
                            </div>
                        </div>
                    </section>
                @endforeach

                <button class="rounded bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800" type="submit">Guardar preferencias</button>
            </form>
        </div>
    </div>
</x-app-layout>
