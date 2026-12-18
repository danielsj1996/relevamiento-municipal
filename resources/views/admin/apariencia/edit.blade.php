<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Apariencia e identidad del portal</h2>
            <p class="mt-1 text-sm text-gray-500">Personalizá el nombre, colores y textos visibles para los vecinos de tu organización.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if(session('apariencia_actualizada'))
                <div class="rounded border border-green-300 bg-green-100 px-4 py-3 text-green-800">{{ session('apariencia_actualizada') }}</div>
            @endif

            @if($errors->any())
                <div class="rounded border border-red-300 bg-red-100 px-4 py-3 text-red-800 text-sm">
                    @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('admin.apariencia.update') }}" class="bg-white rounded-lg shadow p-6 space-y-6">
                @csrf @method('PATCH')

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium mb-1" for="public_name">Nombre público del portal</label>
                        <input class="w-full rounded border-gray-300" id="public_name" name="public_name" value="{{ old('public_name', $settings->public_name) }}" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1" for="institution_name">Nombre institucional / zona</label>
                        <input class="w-full rounded border-gray-300" id="institution_name" name="institution_name" value="{{ old('institution_name', $settings->institution_name) }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1" for="primary_color">Color principal</label>
                        <input class="h-10 w-full rounded border-gray-300" type="color" id="primary_color" name="primary_color" value="{{ old('primary_color', $settings->primary_color ?: '#174b65') }}" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1" for="secondary_color">Color secundario</label>
                        <input class="h-10 w-full rounded border-gray-300" type="color" id="secondary_color" name="secondary_color" value="{{ old('secondary_color', $settings->secondary_color ?: '#28a6a6') }}" required>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1" for="welcome_text">Título de bienvenida</label>
                    <input class="w-full rounded border-gray-300" id="welcome_text" name="welcome_text" value="{{ old('welcome_text', $settings->welcome_text) }}" placeholder="Tu barrio tiene mucho que pedir.">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1" for="description">Descripción en portada</label>
                    <textarea class="w-full rounded border-gray-300" id="description" name="description" rows="3" placeholder="Contanos qué necesita tu zona...">{{ old('description', $settings->description) }}</textarea>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium mb-1" for="contact_email">Correo de contacto</label>
                        <input class="w-full rounded border-gray-300" type="email" id="contact_email" name="contact_email" value="{{ old('contact_email', $settings->contact_email) }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1" for="contact_phone">Teléfono de contacto</label>
                        <input class="w-full rounded border-gray-300" id="contact_phone" name="contact_phone" value="{{ old('contact_phone', $settings->contact_phone) }}">
                    </div>
                </div>

                <div class="flex justify-end">
                    <button class="rounded bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800" type="submit">Guardar apariencia</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
