<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Nueva organización</h2>
            <a class="text-sm text-blue-700" href="{{ route('superadmin.tenants.index') }}">Volver</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            @if($errors->any())
                <div class="mb-6 rounded border border-red-300 bg-red-100 px-4 py-3 text-red-800 text-sm">
                    @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('superadmin.tenants.store') }}" class="space-y-6 bg-white p-6 rounded-lg shadow">
                @csrf

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium mb-1" for="name">Nombre de la organización</label>
                        <input class="w-full rounded border-gray-300" id="name" name="name" value="{{ old('name') }}" required placeholder="Ej. Equipo Territorial Yerba Buena">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1" for="slug">Slug interno</label>
                        <input class="w-full rounded border-gray-300" id="slug" name="slug" value="{{ old('slug') }}" required placeholder="ej. yerba-buena">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1" for="host">Dominio o subdominio</label>
                        <input class="w-full rounded border-gray-300" id="host" name="host" value="{{ old('host') }}" required placeholder="ej. yerbabuena.tudominio.com">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1" for="public_name">Nombre público del portal</label>
                        <input class="w-full rounded border-gray-300" id="public_name" name="public_name" value="{{ old('public_name', 'Relevamiento Vecinal') }}" required>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium mb-1" for="institution_name">Nombre institucional (opcional)</label>
                        <input class="w-full rounded border-gray-300" id="institution_name" name="institution_name" value="{{ old('institution_name') }}">
                    </div>
                </div>

                <div>
                    <h3 class="font-semibold text-sm text-gray-700 mb-2">Localidades habilitadas</h3>
                    <div class="max-h-72 overflow-y-auto border rounded p-3 space-y-2">
                        @foreach($municipios as $municipio)
                            @php($municipioLocalidades = $municipio->localidades)
                            @php($localidadesSeleccionadas = collect(old('localidad_ids', []))->map(fn ($id) => (int) $id))
                            <details class="border-b pb-2">
                                <summary class="cursor-pointer text-sm font-medium">
                                    {{ $municipio->nombre }} (código {{ $municipio->codigo_oficial }}, {{ $municipioLocalidades->count() }} localidades)
                                </summary>
                                <label class="my-2 flex items-center gap-2 text-sm font-medium">
                                    <input type="checkbox" data-select-municipio="{{ $municipio->id }}" @checked($municipioLocalidades->isNotEmpty() && $municipioLocalidades->every(fn ($localidad) => $localidadesSeleccionadas->contains($localidad->id)))>
                                    Habilitar todas las localidades
                                </label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pl-3">
                                    @foreach($municipioLocalidades as $localidad)
                                        <label class="flex items-center gap-2 text-sm">
                                            <input type="checkbox" name="localidad_ids[]" value="{{ $localidad->id }}" data-municipio-localidad="{{ $municipio->id }}" @checked($localidadesSeleccionadas->contains($localidad->id))>
                                            <span>{{ $localidad->nombre }} (CP {{ $localidad->codigo_postal }})</span>
                                        </label>
                                    @endforeach
                                </div>
                            </details>
                        @endforeach
                        @php($localidadesSinMunicipio = $localidades->whereNull('municipio_id'))
                        @if($localidadesSinMunicipio->isNotEmpty())
                            <details class="border-b pb-2">
                                <summary class="cursor-pointer text-sm font-medium">Sin municipio asignado ({{ $localidadesSinMunicipio->count() }})</summary>
                                @foreach($localidadesSinMunicipio as $localidad)
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="localidad_ids[]" value="{{ $localidad->id }}" @checked(in_array($localidad->id, old('localidad_ids', [])))>
                                        <span>{{ $localidad->nombre }}</span>
                                    </label>
                                @endforeach
                            </details>
                        @endif
                    </div>
                </div>

                <div class="border-t pt-4">
                    <h3 class="font-semibold text-base text-gray-800 mb-3">Primer Administrador de la organización</h3>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-sm font-medium mb-1" for="admin_name">Nombre y apellido</label>
                            <input class="w-full rounded border-gray-300" id="admin_name" name="admin_name" value="{{ old('admin_name') }}" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1" for="admin_municipio_id">Municipio o comuna del Administrador</label>
                            <select class="w-full rounded border-gray-300" id="admin_municipio_id" name="admin_municipio_id" required>
                                <option value="">Seleccioná un municipio</option>
                                @foreach($municipios as $municipio)
                                    <option value="{{ $municipio->id }}" @selected((string) old('admin_municipio_id') === (string) $municipio->id)>{{ $municipio->nombre }} (código {{ $municipio->codigo_oficial }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1" for="admin_username">Usuario</label>
                            <input class="w-full rounded border-gray-300" id="admin_username" name="admin_username" value="{{ old('admin_username') }}" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1" for="admin_email">Correo electrónico</label>
                            <input class="w-full rounded border-gray-300" type="email" id="admin_email" name="admin_email" value="{{ old('admin_email') }}" required>
                        </div>
                        <div></div>
                        <div>
                            <label class="block text-sm font-medium mb-1" for="admin_password">Contraseña (mín. 12 caracteres, mayúscula, minúscula, número y símbolo)</label>
                            <input class="w-full rounded border-gray-300" type="password" id="admin_password" name="admin_password" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1" for="admin_password_confirmation">Confirmar contraseña</label>
                            <input class="w-full rounded border-gray-300" type="password" id="admin_password_confirmation" name="admin_password_confirmation" required>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <a class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-800" href="{{ route('superadmin.tenants.index') }}">Cancelar</a>
                    <button class="rounded bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800" type="submit">Crear organización</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        document.querySelectorAll('[data-select-municipio]').forEach((selector) => {
            selector.addEventListener('change', () => {
                document.querySelectorAll(`[data-municipio-localidad="${selector.dataset.selectMunicipio}"]`).forEach((localidad) => {
                    localidad.checked = selector.checked;
                });
            });
        });
    </script>
</x-app-layout>
