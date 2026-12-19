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
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium mb-1" for="municipio_id">Municipio o comuna de la organización</label>
                        <select class="w-full rounded border-gray-300" id="municipio_id" name="municipio_id" required>
                            <option value="">Seleccioná un municipio</option>
                            @foreach($municipios as $municipio)
                                <option value="{{ $municipio->id }}" @selected((string) old('municipio_id') === (string) $municipio->id)>
                                    {{ $municipio->nombre }} (código {{ $municipio->codigo_oficial }})
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-500">El formulario público habilitará automáticamente todas las localidades oficiales de este municipio.</p>
                    </div>
                </div>

                <div>
                    <h3 class="font-semibold text-sm text-gray-700 mb-2">Localidades habilitadas</h3>
                    <p class="text-sm text-gray-600">El municipio seleccionado también quedará asignado al Administrador. Todas sus localidades oficiales se habilitarán en el formulario público de esta organización.</p>
                </div>

                <div class="border-t pt-4">
                    <h3 class="font-semibold text-base text-gray-800 mb-3">Primer Administrador de la organización</h3>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <p class="text-sm text-gray-600 sm:col-span-2">Su cuenta Administrador quedará asignada al municipio o comuna seleccionado arriba.</p>
                        <div>
                            <label class="block text-sm font-medium mb-1" for="admin_name">Nombre y apellido</label>
                            <input class="w-full rounded border-gray-300" id="admin_name" name="admin_name" value="{{ old('admin_name') }}" required>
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
</x-app-layout>
