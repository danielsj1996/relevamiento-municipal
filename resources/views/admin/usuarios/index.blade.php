<x-app-layout title="Usuarios y permisos | Relevamiento Vecinal">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Usuarios y permisos</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if(session('usuario_creado') || session('rol_actualizado'))
                <div class="rounded border border-green-300 bg-green-100 px-4 py-3 text-green-800">
                    {{ session('usuario_creado') ?? session('rol_actualizado') }}
                </div>
            @endif
            @if($errors->any())
                <div class="rounded border border-red-300 bg-red-100 px-4 py-3 text-red-800" role="alert">
                    @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            <section class="rounded-lg bg-white p-5 shadow">
                <h3 class="mb-2 text-lg font-semibold">Crear cuenta</h3>
                <p class="mb-4 text-sm text-gray-600">Compartí la contraseña inicial por un canal seguro. El correo se marca verificado porque el administrador confirma que pertenece a la persona.</p>
                <form method="POST" action="{{ route('admin.usuarios.store') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf
                    <label class="text-sm">Nombre
                        <input class="mt-1 w-full rounded border-gray-300" name="name" value="{{ old('name') }}" maxlength="255" required>
                    </label>
                    <label class="text-sm">Usuario
                        <input class="mt-1 w-full rounded border-gray-300" name="username" value="{{ old('username') }}" maxlength="50" autocomplete="off" required>
                    </label>
                    <label class="text-sm">Correo verificado
                        <input class="mt-1 w-full rounded border-gray-300" name="email" type="email" value="{{ old('email') }}" maxlength="255" required>
                    </label>
                    <label class="text-sm">Rol
                        <select class="mt-1 w-full rounded border-gray-300" name="role" required>
                            @foreach($roles as $value => $label)<option value="{{ $value }}" @selected(old('role', 'operador') === $value)>{{ $label }}</option>@endforeach
                        </select>
                    </label>
                    <label class="text-sm">Municipio o comuna
                        <select class="mt-1 w-full rounded border-gray-300" name="municipio_id" required>
                            <option value="">Seleccioná un municipio</option>
                            @foreach($municipios as $municipio)
                                <option value="{{ $municipio->id }}" @selected((string) old('municipio_id') === (string) $municipio->id)>{{ $municipio->nombre }} (código {{ $municipio->codigo_oficial }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm">Contraseña inicial
                        <input class="mt-1 w-full rounded border-gray-300" name="password" type="password" minlength="12" autocomplete="new-password" required>
                        <span class="mt-1 block text-xs text-gray-500">Mínimo 12 caracteres, con mayúsculas, minúsculas, número y símbolo.</span>
                    </label>
                    <label class="text-sm">Confirmar contraseña
                        <input class="mt-1 w-full rounded border-gray-300" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
                    </label>
                    <label class="flex items-start gap-2 text-sm sm:col-span-2">
                        <input class="mt-1 rounded border-gray-300" name="confirmar_email" type="checkbox" value="1" required>
                        <span>Confirmo que verifiqué este correo con la persona antes de habilitar la recuperación de cuenta.</span>
                    </label>
                    <button class="w-fit rounded bg-blue-700 px-4 py-2 text-white" type="submit">Crear usuario</button>
                </form>
            </section>

            <section class="rounded-lg bg-white p-5 shadow">
                <h3 class="mb-4 text-lg font-semibold">Cuentas existentes</h3>
                <div class="space-y-4">
                    @foreach($usuarios as $usuario)
                        <div class="flex flex-wrap items-center gap-4 border-t pt-4">
                            <div class="min-w-56 flex-1">
                                <p class="font-medium">{{ $usuario->name }} @if($usuario->is(auth()->user()))<span class="text-xs text-gray-500">(tu cuenta)</span>@endif</p>
                                <p class="text-sm text-gray-600">{{ '@'.$usuario->username }} · {{ $usuario->email }}</p>
                                <p class="text-xs text-gray-500">Rol: {{ $roles[$usuario->role] }}{{ $usuario->isSuperadmin() ? ' · Superusuario' : '' }}</p>
                                <p class="text-xs text-gray-500">Municipio: {{ $usuario->municipio?->nombre ?? 'Sin asignar' }}</p>
                            </div>
                            @if($usuario->is(auth()->user()))
                                <span class="text-sm text-gray-600">{{ $roles[$usuario->role] }}</span>
                                <span class="text-xs text-gray-500">No podés cambiar tu propio rol.</span>
                            @else
                                <form method="POST" action="{{ route('admin.usuarios.rol', $usuario) }}" class="flex items-center gap-2">
                                    @csrf @method('PATCH')
                                    <label class="sr-only" for="role-{{ $usuario->id }}">Rol de {{ $usuario->name }}</label>
                                    <select class="rounded border-gray-300 text-sm" id="role-{{ $usuario->id }}" name="role">
                                        @foreach($roles as $value => $label)<option value="{{ $value }}" @selected($usuario->role === $value)>{{ $label }}</option>@endforeach
                                    </select>
                                    <button class="rounded bg-gray-700 px-3 py-2 text-sm text-white" type="submit">Guardar rol</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rounded-lg bg-white p-5 shadow">
                <h3 class="mb-4 text-lg font-semibold">Historial de roles</h3>
                <div class="space-y-3">
                    @forelse($historial as $cambio)
                        <div class="border-t pt-3 text-sm">
                            <strong>{{ $cambio->usuario?->name ?? 'Cuenta' }}</strong>:
                            {{ $cambio->rol_anterior ? ($roles[$cambio->rol_anterior] ?? $cambio->rol_anterior).' → ' : '' }}{{ $roles[$cambio->rol_nuevo] ?? $cambio->rol_nuevo }}
                            <span class="text-gray-500">· {{ $cambio->actor?->name ?? 'Sistema' }} · {{ $cambio->registrado_at->format('d/m/Y H:i') }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Todavía no hay cambios de roles.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
