<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        Ingresá el correo electrónico asociado a tu cuenta. Te enviaremos tu usuario si la dirección está verificada.
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('username.email') }}">
        @csrf

        <div>
            <x-input-label for="email" value="Correo electrónico" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900" href="{{ route('login') }}">Volver al inicio de sesión</a>
            <x-primary-button>Enviar mi usuario</x-primary-button>
        </div>
    </form>
</x-guest-layout>
