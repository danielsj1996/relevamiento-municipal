<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Administración de catálogos</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if(session('catalogo_actualizado'))
                <div class="rounded border border-green-300 bg-green-100 px-4 py-3 text-green-800">{{ session('catalogo_actualizado') }}</div>
            @endif
            @if($errors->any())
                <div class="rounded border border-red-300 bg-red-100 px-4 py-3 text-red-800" role="alert">
                    @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            <section class="rounded-lg bg-white p-5 shadow">
                <h3 class="mb-4 text-lg font-semibold">Localidades</h3>
                <form method="POST" action="{{ route('admin.catalogos.localidades.store') }}" class="mb-5 flex flex-wrap items-end gap-3">
                    @csrf
                    <label class="min-w-60 flex-1 text-sm">Nueva localidad
                        <input class="mt-1 w-full rounded border-gray-300" name="nombre" maxlength="255" required>
                    </label>
                    <button class="rounded bg-blue-700 px-4 py-2 text-white" type="submit">Agregar</button>
                </form>
                <div class="space-y-3">
                    @foreach($localidades as $localidad)
                        <div class="flex flex-wrap items-center gap-3 border-t pt-3">
                            <form method="POST" action="{{ route('admin.catalogos.localidades.update', $localidad) }}" class="flex min-w-60 flex-1 items-center gap-2">
                                @csrf @method('PATCH')
                                <input class="w-full rounded border-gray-300" name="nombre" value="{{ $localidad->nombre }}" maxlength="255" required>
                                <button class="rounded bg-gray-700 px-3 py-2 text-sm text-white" type="submit">Guardar</button>
                            </form>
                            <span class="text-sm text-gray-500">{{ $localidad->barrios_count }} barrios</span>
                            <form method="POST" action="{{ route('admin.catalogos.localidades.estado', $localidad) }}">
                                @csrf @method('PATCH')
                                <button class="rounded px-3 py-2 text-sm {{ $localidad->activa ? 'bg-amber-100 text-amber-900' : 'bg-green-100 text-green-900' }}" type="submit">
                                    {{ $localidad->activa ? 'Deshabilitar' : 'Habilitar' }}
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rounded-lg bg-white p-5 shadow">
                <h3 class="mb-4 text-lg font-semibold">Barrios</h3>
                <form method="POST" action="{{ route('admin.catalogos.barrios.store') }}" class="mb-5 grid grid-cols-1 items-end gap-3 sm:grid-cols-3">
                    @csrf
                    <label class="text-sm">Localidad
                        <select class="mt-1 w-full rounded border-gray-300" name="localidad_id" required>
                            <option value="">Seleccionar...</option>
                            @foreach($localidadesActivas as $localidad)<option value="{{ $localidad->id }}">{{ $localidad->nombre }}</option>@endforeach
                        </select>
                    </label>
                    <label class="text-sm">Nuevo barrio
                        <input class="mt-1 w-full rounded border-gray-300" name="nombre" maxlength="255" required>
                    </label>
                    <button class="rounded bg-blue-700 px-4 py-2 text-white" type="submit">Agregar</button>
                </form>
                <div class="space-y-3">
                    @foreach($barrios as $barrio)
                        <div class="flex flex-wrap items-center gap-3 border-t pt-3">
                            <span class="min-w-48 text-sm text-gray-500">{{ $barrio->localidad?->nombre }}</span>
                            <form method="POST" action="{{ route('admin.catalogos.barrios.update', $barrio) }}" class="flex min-w-60 flex-1 items-center gap-2">
                                @csrf @method('PATCH')
                                <input class="w-full rounded border-gray-300" name="nombre" value="{{ $barrio->nombre }}" maxlength="255" required>
                                <button class="rounded bg-gray-700 px-3 py-2 text-sm text-white" type="submit">Guardar</button>
                            </form>
                            <form method="POST" action="{{ route('admin.catalogos.barrios.estado', $barrio) }}">
                                @csrf @method('PATCH')
                                <button class="rounded px-3 py-2 text-sm {{ $barrio->activo ? 'bg-amber-100 text-amber-900' : 'bg-green-100 text-green-900' }}" type="submit">
                                    {{ $barrio->activo ? 'Deshabilitar' : 'Habilitar' }}
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rounded-lg bg-white p-5 shadow">
                <h3 class="mb-4 text-lg font-semibold">Categorías</h3>
                <form method="POST" action="{{ route('admin.catalogos.categorias.store') }}" class="mb-5 grid grid-cols-1 items-end gap-3 sm:grid-cols-3">
                    @csrf
                    <label class="text-sm">Nueva categoría
                        <input class="mt-1 w-full rounded border-gray-300" name="nombre" maxlength="255" required>
                    </label>
                    <label class="text-sm">Descripción opcional
                        <input class="mt-1 w-full rounded border-gray-300" name="descripcion" maxlength="255">
                    </label>
                    <button class="rounded bg-blue-700 px-4 py-2 text-white" type="submit">Agregar</button>
                </form>
                <div class="space-y-3">
                    @foreach($categorias as $categoria)
                        <div class="flex flex-wrap items-center gap-3 border-t pt-3">
                            <form method="POST" action="{{ route('admin.catalogos.categorias.update', $categoria) }}" class="grid min-w-60 flex-1 grid-cols-1 gap-2 sm:grid-cols-2">
                                @csrf @method('PATCH')
                                <input class="w-full rounded border-gray-300" name="nombre" value="{{ $categoria->nombre }}" maxlength="255" required>
                                <input class="w-full rounded border-gray-300" name="descripcion" value="{{ $categoria->descripcion }}" maxlength="255" placeholder="Descripción opcional">
                                <button class="w-fit rounded bg-gray-700 px-3 py-2 text-sm text-white" type="submit">Guardar</button>
                            </form>
                            <form method="POST" action="{{ route('admin.catalogos.categorias.estado', $categoria) }}">
                                @csrf @method('PATCH')
                                <button class="rounded px-3 py-2 text-sm {{ $categoria->activa ? 'bg-amber-100 text-amber-900' : 'bg-green-100 text-green-900' }}" type="submit">
                                    {{ $categoria->activa ? 'Deshabilitar' : 'Habilitar' }}
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
