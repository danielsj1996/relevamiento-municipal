<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Notificaciones</h2>
            @if(Auth::user()->hasRole(\App\Models\User::ROLE_ADMINISTRADOR))
                <a class="text-sm font-medium text-blue-700 underline" href="{{ route('admin.notificaciones.configuracion') }}">Configurar correos por estado</a>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            @if(session('notificacion_actualizada'))
                <div class="mb-4 rounded border border-green-200 bg-green-50 p-3 text-green-800" role="status">{{ session('notificacion_actualizada') }}</div>
            @endif

            @if($notificaciones->contains(fn ($notificacion) => is_null($notificacion->read_at)))
                <form method="POST" action="{{ route('admin.notificaciones.leer-todas') }}" class="mb-4 text-right">
                    @csrf
                    @method('PATCH')
                    <button class="text-sm font-medium text-blue-700 underline" type="submit">Marcar todas como leídas</button>
                </form>
            @endif

            <div class="space-y-3">
                @forelse($notificaciones as $notificacion)
                    @php($participacionId = $notificacion->data['participacion_id'] ?? null)
                    <article class="rounded-lg border p-4 {{ $notificacion->read_at ? 'border-gray-200 bg-white' : 'border-blue-200 bg-blue-50' }}">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p class="font-medium text-gray-900">{{ $notificacion->data['mensaje'] ?? 'Tenés una notificación nueva.' }}</p>
                                <p class="mt-1 text-sm text-gray-500">{{ $notificacion->created_at->format('d/m/Y H:i') }}</p>
                                @if($participacionId && Auth::user()->hasRole(\App\Models\User::ROLE_ADMINISTRADOR, \App\Models\User::ROLE_OPERADOR))
                                    <a class="mt-2 inline-block text-sm font-medium text-blue-700 underline" href="{{ route('admin.participaciones.show', $participacionId) }}">Ver participación</a>
                                @endif
                            </div>
                            @unless($notificacion->read_at)
                                <form method="POST" action="{{ route('admin.notificaciones.leer', $notificacion->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="text-sm font-medium text-blue-700 underline" type="submit">Marcar como leída</button>
                                </form>
                            @else
                                <span class="text-sm text-gray-500">Leída</span>
                            @endunless
                        </div>
                    </article>
                @empty
                    <div class="rounded-lg border border-gray-200 bg-white p-8 text-center text-gray-600">Todavía no tenés notificaciones.</div>
                @endforelse
            </div>

            <div class="mt-4">{{ $notificaciones->links() }}</div>
        </div>
    </div>
</x-app-layout>
