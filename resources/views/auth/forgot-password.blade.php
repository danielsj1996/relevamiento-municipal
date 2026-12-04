<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        Ingresá tu usuario o correo electrónico. Si la cuenta existe y tiene un correo verificado, enviaremos allí un enlace para restablecer la contraseña.
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <!-- Username or email -->
        <div>
            <x-input-label for="identifier" value="Usuario o correo electrónico" />
            <x-text-input id="identifier" class="block mt-1 w-full" type="text" name="identifier" :value="old('identifier')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('identifier')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 me-4" href="{{ route('username.request') }}">Olvidé mi usuario</a>
            <x-primary-button>
                Enviar enlace de recuperación
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
