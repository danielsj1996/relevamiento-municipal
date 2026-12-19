<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Organizaciones y clientes</h2>
                <p class="mt-1 text-sm text-gray-500">Gestión centralizada de clientes, dominios y métricas agregadas.</p>
            </div>
            <a href="{{ route('superadmin.tenants.create') }}" class="rounded bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800">
                Nueva organización
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if(session('tenant_actualizado'))
                <div class="rounded border border-green-300 bg-green-100 px-4 py-3 text-green-800">{{ session('tenant_actualizado') }}</div>
            @endif
            @if($errors->any())
                <div class="rounded border border-red-300 bg-red-100 px-4 py-3 text-red-800 text-sm" role="alert">
                    @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            <div class="bg-white rounded-lg shadow overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Organización</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dominios</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Usuarios</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Participaciones</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Estado</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($tenants as $tenant)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900">{{ $tenant->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $tenant->slug }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    @foreach($tenant->domains as $domain)
                                        <span class="inline-block rounded bg-gray-100 px-2 py-0.5 text-xs text-gray-700 mr-1 mb-1">{{ $domain->host }}</span>
                                    @endforeach
                                </td>
                                <td class="px-4 py-3">{{ $tenant->users_count }}</td>
                                <td class="px-4 py-3">{{ $tenant->participaciones_count }}</td>
                                <td class="px-4 py-3">
                                    @if($tenant->active)
                                        <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">Activa</span>
                                    @else
                                        <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-800">Suspendida</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a class="text-blue-700 font-medium mr-3" href="{{ route('superadmin.tenants.show', $tenant) }}">Administrar</a>
                                    <form class="inline" method="POST" action="{{ route('superadmin.tenants.destroy', $tenant) }}" onsubmit="return confirm('¿Eliminar esta organización y todos sus datos? Esta acción no se puede deshacer.');">
                                        @csrf @method('DELETE')
                                        <button class="font-medium text-red-700 hover:text-red-900" type="submit">Eliminar organización</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No hay organizaciones registradas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
