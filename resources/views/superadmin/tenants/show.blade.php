<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $tenant->name }}</h2>
                <p class="text-sm text-gray-500">Slug: {{ $tenant->slug }} · {{ $participacionesCount }} participaciones registradas</p>
            </div>
            <div class="flex gap-2">
                <form method="POST" action="{{ route('superadmin.tenants.toggle', $tenant) }}">
                    @csrf @method('PATCH')
                    <button class="rounded px-4 py-2 text-sm font-medium text-white {{ $tenant->active ? 'bg-amber-600 hover:bg-amber-700' : 'bg-green-700 hover:bg-green-800' }}" type="submit">
                        {{ $tenant->active ? 'Suspender servicio' : 'Habilitar servicio' }}
                    </button>
                </form>
                <form method="POST" action="{{ route('superadmin.tenants.destroy', $tenant) }}" onsubmit="return confirm('¿Eliminar esta organización y todos sus datos? Esta acción no se puede deshacer.');">
                    @csrf @method('DELETE')
                    <button class="rounded bg-red-700 px-4 py-2 text-sm font-medium text-white hover:bg-red-800" type="submit">
                        Eliminar
                    </button>
                </form>
                <a class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-800" href="{{ route('superadmin.tenants.index') }}">Volver</a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if(session('tenant_actualizado'))
                <div class="rounded border border-green-300 bg-green-100 px-4 py-3 text-green-800">{{ session('tenant_actualizado') }}</div>
            @endif

            @if($errors->any())
                <div class="rounded border border-red-300 bg-red-100 px-4 py-3 text-red-800 text-sm">
                    @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <section class="bg-white rounded-lg shadow p-6 space-y-4">
                    <h3 class="font-semibold text-lg">Dominios asociados</h3>
                    <ul class="divide-y divide-gray-100 text-sm">
                        @foreach($tenant->domains as $domain)
                            <li class="py-2 flex justify-between">
                                <span>{{ $domain->host }}</span>
                                <span class="text-xs text-gray-500">{{ $domain->is_primary ? 'Principal' : 'Alias' }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <form method="POST" action="{{ route('superadmin.tenants.domains.store', $tenant) }}" class="flex gap-2 pt-2">
                        @csrf
                        <input class="flex-1 rounded border-gray-300 text-sm" name="host" placeholder="nuevo.dominio.com" required>
                        <button class="rounded bg-blue-700 px-4 py-2 text-sm text-white" type="submit">Agregar</button>
                    </form>
                </section>

                <section class="bg-white rounded-lg shadow p-6 space-y-4">
                    <h3 class="font-semibold text-lg">Localidades habilitadas</h3>
                    <form method="POST" action="{{ route('superadmin.tenants.localidades.sync', $tenant) }}" class="space-y-4">
                        @csrf @method('PUT')
                        @php($habilitadas = $tenant->localidades->pluck('id')->all())
                        <div class="max-h-72 overflow-y-auto border rounded p-3 space-y-2">
                            @foreach($municipios as $municipio)
                                @php($municipioLocalidades = $municipio->localidades)
                                <details class="border-b pb-2">
                                    <summary class="cursor-pointer text-sm font-medium">
                                        {{ $municipio->nombre }} (código {{ $municipio->codigo_oficial }}, {{ $municipioLocalidades->count() }} localidades)
                                    </summary>
                                    <label class="my-2 flex items-center gap-2 text-sm font-medium">
                                        <input type="checkbox" data-select-municipio="{{ $municipio->id }}" @checked($municipioLocalidades->isNotEmpty() && $municipioLocalidades->every(fn ($localidad) => in_array($localidad->id, $habilitadas)))>
                                        Habilitar todas las localidades
                                    </label>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pl-3">
                                        @foreach($municipioLocalidades as $localidad)
                                            <label class="flex items-center gap-2 text-sm">
                                                <input type="checkbox" name="localidad_ids[]" value="{{ $localidad->id }}" data-municipio-localidad="{{ $municipio->id }}" @checked(in_array($localidad->id, $habilitadas))>
                                                <span>{{ $localidad->nombre }} (CP {{ $localidad->codigo_postal }})</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </details>
                            @endforeach
                            @php($localidadesSinMunicipio = $todasLocalidades->whereNull('municipio_id'))
                            @if($localidadesSinMunicipio->isNotEmpty())
                                <details class="border-b pb-2">
                                    <summary class="cursor-pointer text-sm font-medium">Sin municipio asignado ({{ $localidadesSinMunicipio->count() }})</summary>
                                    @foreach($localidadesSinMunicipio as $localidad)
                                        <label class="flex items-center gap-2 text-sm">
                                            <input type="checkbox" name="localidad_ids[]" value="{{ $localidad->id }}" @checked(in_array($localidad->id, $habilitadas))>
                                            <span>{{ $localidad->nombre }}</span>
                                        </label>
                                    @endforeach
                                </details>
                            @endif
                        </div>
                        <button class="rounded bg-blue-700 px-4 py-2 text-sm text-white" type="submit">Guardar localidades</button>
                    </form>
                </section>
            </div>

            <section class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold text-lg mb-4">Usuarios de la organización ({{ $usuarios->count() }})</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Nombre</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Usuario</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Correo</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Rol</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Municipio o comuna</th>
                                <th class="px-4 py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($usuarios as $usuario)
                                <tr>
                                    <td class="px-4 py-2">{{ $usuario->name }}</td>
                                    <td class="px-4 py-2">{{ $usuario->username }}</td>
                                    <td class="px-4 py-2">{{ $usuario->email }}</td>
                                    <td class="px-4 py-2">
                                        {{ $usuario->isSuperadmin() ? 'Superusuario · ' : '' }}{{ \App\Models\User::ROLE_LABELS[$usuario->role] ?? $usuario->role }}
                                    </td>
                                    <td class="px-4 py-2">
                                        <form method="POST" action="{{ route('superadmin.tenants.users.municipio', [$tenant, $usuario->id]) }}" class="flex items-center gap-2">
                                            @csrf @method('PATCH')
                                            <label class="sr-only" for="municipio-{{ $usuario->id }}">Municipio de {{ $usuario->name }}</label>
                                            <select class="rounded border-gray-300 text-sm" id="municipio-{{ $usuario->id }}" name="municipio_id" required>
                                                <option value="" disabled @selected(! $usuario->municipio_id)>Seleccioná un municipio</option>
                                                @foreach($municipios as $municipio)
                                                    <option value="{{ $municipio->id }}" @selected((int) $usuario->municipio_id === $municipio->id)>{{ $municipio->nombre }} (código {{ $municipio->codigo_oficial }})</option>
                                                @endforeach
                                            </select>
                                            <button class="rounded bg-gray-700 px-3 py-2 text-sm text-white" type="submit">Guardar</button>
                                        </form>
                                    </td>
                                    <td class="px-4 py-2 text-right">
                                        @unless($usuario->is(auth()->user()))
                                            <form method="POST" action="{{ route('superadmin.tenants.users.destroy', [$tenant, $usuario->id]) }}" onsubmit="return confirm('¿Eliminar la cuenta de {{ $usuario->name }}? Esta acción no se puede deshacer.');">
                                                @csrf @method('DELETE')
                                                <button class="text-sm font-medium text-red-700 hover:text-red-900" type="submit">Eliminar cuenta</button>
                                            </form>
                                        @endunless
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-4 py-4 text-center text-gray-500">Sin usuarios registrados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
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
