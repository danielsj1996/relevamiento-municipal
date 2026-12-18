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
                    <button class="rounded px-4 py-2 text-sm font-medium text-white {{ $tenant->active ? 'bg-red-700 hover:bg-red-800' : 'bg-green-700 hover:bg-green-800' }}" type="submit">
                        {{ $tenant->active ? 'Suspender servicio' : 'Habilitar servicio' }}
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
                        <div class="grid grid-cols-2 gap-2 max-h-48 overflow-y-auto border rounded p-3">
                            @foreach($todasLocalidades as $localidad)
                                <label class="flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="localidad_ids[]" value="{{ $localidad->id }}" @checked(in_array($localidad->id, $habilitadas))>
                                    <span>{{ $localidad->nombre }}</span>
                                </label>
                            @endforeach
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
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($usuarios as $usuario)
                                <tr>
                                    <td class="px-4 py-2">{{ $usuario->name }}</td>
                                    <td class="px-4 py-2">{{ $usuario->username }}</td>
                                    <td class="px-4 py-2">{{ $usuario->email }}</td>
                                    <td class="px-4 py-2">{{ \App\Models\User::ROLE_LABELS[$usuario->role] ?? $usuario->role }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-4 text-center text-gray-500">Sin usuarios registrados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
