@extends('portal.layout')
@section('title', 'Participación vecinal')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12">
            <h1 class="mb-2">Participación vecinal</h1>
            <p class="text-secondary">Contanos qué necesita tu barrio o qué te gustaría mejorar. Participar es voluntario y tus datos personales son opcionales.</p>

            @if (session('participacion_recibida'))
                <div class="alert alert-success">
                    {{ session('participacion_recibida') }}
                    @if(session('codigo_seguimiento'))
                        <div class="mt-2">
                            <strong>Guardá tu código privado de seguimiento:</strong>
                            <code class="fs-5">{{ session('codigo_seguimiento') }}</code>
                            <br>
                            <a href="{{ route('seguimiento', session('codigo_seguimiento')) }}">Consultar el estado de esta participación</a>
                        </div>
                    @endif
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger"><strong>Revisá los datos:</strong><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif

            @include('portal.partials.categorias', ['categoriaSeleccionada' => $categoriaSeleccionada])

            @if ($categoriaSeleccionada || old('categoria_id') || $errors->any())
                <div class="row justify-content-center">
                    <div class="col-lg-9" id="formulario-participacion">
                        <h2 class="h3 mb-4">Completá tu participación</h2>
            @if ($localidades->isEmpty())
                <div class="alert alert-warning">El formulario estará disponible para enviar cuando se carguen localidades y barrios validados.</div>
            @else
            <form method="POST" action="{{ route('participar.store') }}" enctype="multipart/form-data" id="participacion-form">
                @csrf
                <input type="hidden" name="huella_envio" id="huella-envio">

                <div class="card mb-4"><div class="card-body">
                    <h2 class="h5">Tipo de participación</h2>
                    <label class="form-label" for="modalidad">Modalidad</label>
                    <select class="form-select" name="modalidad" id="modalidad" required>
                        <option value="">Seleccione...</option>
                        <option value="problematica" @selected(old('modalidad') === 'problematica')>Informar una problemática</option>
                        <option value="necesidad" @selected(old('modalidad') === 'necesidad')>Expresar una necesidad</option>
                        <option value="propuesta" @selected(old('modalidad') === 'propuesta')>Proponer una solución</option>
                        <option value="problematica_y_propuesta" @selected(old('modalidad') === 'problematica_y_propuesta')>Informar una problemática y proponer una solución</option>
                    </select>
                </div></div>

                <div class="card mb-4"><div class="card-body">
                    <h2 class="h5">Ubicación y categoría</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="localidad_id">Localidad</label>
                            <select class="form-select" name="localidad_id" id="localidad_id" required>
                                <option value="">Seleccione...</option>
                                @foreach ($localidades as $localidad)<option value="{{ $localidad->id }}" @selected((string) old('localidad_id') === (string) $localidad->id)>{{ $localidad->nombre }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="barrio_id">Barrio</label>
                            <select class="form-select" name="barrio_id" id="barrio_id" required><option value="">Seleccione una localidad...</option></select>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label" for="categoria_id">Categoría</label>
                            <select class="form-select" name="categoria_id" id="categoria_id" required>
                                <option value="">Seleccione...</option>
                                @foreach ($categorias as $categoria)<option value="{{ $categoria->id }}" @selected((string) old('categoria_id', $categoriaSeleccionada) === (string) $categoria->id)>{{ $categoria->nombre }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label" for="direccion_referencia">Dirección o referencia</label>
                            <div class="input-group">
                                <input class="form-control" name="direccion_referencia" id="direccion_referencia" maxlength="255" value="{{ old('direccion_referencia') }}" placeholder="Ej. Av. San Martín 450">
                                <button class="btn btn-outline-primary" type="button" id="search-location">Ubicar en el mapa</button>
                            </div>
                        </div>
                        <input type="hidden" name="latitud" id="latitud" value="{{ old('latitud') }}">
                        <input type="hidden" name="longitud" id="longitud" value="{{ old('longitud') }}">
                        <div class="col-12">
                            <label class="form-label" for="location-picker-map">Ubicación aproximada (opcional)</label>
                            <div id="location-picker-map" class="location-map rounded" role="application" aria-label="Mapa para marcar una ubicación aproximada"></div>
                            <p class="form-text mb-2">Marcá una zona general, no una dirección exacta. La ubicación se guarda con precisión reducida y no se publica. El mapa utiliza OpenStreetMap.</p>
                            <div class="d-flex align-items-center gap-3">
                                <button class="btn btn-outline-secondary btn-sm" type="button" id="clear-location">Quitar ubicación</button>
                                <span class="small text-secondary" id="location-status" aria-live="polite">No se indicó una ubicación.</span>
                            </div>
                        </div>
                    </div>
                </div></div>

                <div class="card mb-4" id="bloque-problematica">
                    <div class="card-body">
                        <h2 class="h5">Problemática o necesidad</h2>
                        <div class="mb-3"><label class="form-label" for="titulo">Título</label><input class="form-control" name="titulo" id="titulo" maxlength="150" value="{{ old('titulo') }}"></div>
                        <div class="mb-3"><label class="form-label" for="descripcion_problematica">Descripción detallada</label><textarea class="form-control" name="descripcion_problematica" id="descripcion_problematica" rows="5">{{ old('descripcion_problematica') }}</textarea></div>
                        <div class="row g-3">
                            <div class="col-md-4"><label class="form-label" for="antiguedad">Antigüedad</label><input class="form-control" name="antiguedad" id="antiguedad" value="{{ old('antiguedad') }}"></div>
                            <div class="col-md-4"><label class="form-label" for="frecuencia">Frecuencia</label><input class="form-control" name="frecuencia" id="frecuencia" value="{{ old('frecuencia') }}"></div>
                            <div class="col-md-4"><label class="form-label" for="cantidad_personas_afectadas">Personas afectadas aproximadas</label><input class="form-control" type="number" min="0" name="cantidad_personas_afectadas" id="cantidad_personas_afectadas" value="{{ old('cantidad_personas_afectadas') }}"></div>
                            <div class="col-md-12"><label class="form-label" for="nivel_urgencia">Urgencia percibida</label><select class="form-select" name="nivel_urgencia" id="nivel_urgencia"><option value="">Seleccione...</option>@foreach(['baja','media','alta','critica'] as $nivel)<option value="{{ $nivel }}" @selected(old('nivel_urgencia') === $nivel)>{{ ucfirst($nivel) }}</option>@endforeach</select></div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4" id="bloque-propuesta">
                    <div class="card-body">
                        <h2 class="h5">Propuesta de solución</h2>
                        <div class="mb-3"><label class="form-label" for="descripcion_propuesta">Descripción de la solución</label><textarea class="form-control" name="descripcion_propuesta" id="descripcion_propuesta" rows="4">{{ old('descripcion_propuesta') }}</textarea></div>
                        <div class="mb-3"><label class="form-label" for="prioridad">Prioridad sugerida</label><select class="form-select" name="prioridad" id="prioridad"><option value="">Seleccione...</option>@foreach(['baja','media','alta','urgente'] as $nivel)<option value="{{ $nivel }}" @selected(old('prioridad') === $nivel)>{{ ucfirst($nivel) }}</option>@endforeach</select></div>
                        <div><label class="form-label" for="observaciones_propuesta">Observaciones adicionales</label><textarea class="form-control" name="observaciones_propuesta" id="observaciones_propuesta" rows="3">{{ old('observaciones_propuesta') }}</textarea></div>
                    </div>
                </div>

                <div class="card mb-4"><div class="card-body">
                    <h2 class="h5">Fotos opcionales</h2>
                    <input class="form-control" type="file" name="adjuntos[]" accept="image/jpeg,image/png,image/webp" multiple>
                    <div class="form-text">Hasta 4 imágenes JPG, PNG o WEBP de 5 MB cada una.</div>
                </div></div>

                <div class="card mb-4"><div class="card-body">
                    <h2 class="h5">Datos personales opcionales</h2>
                    <p class="text-secondary small">Nunca se muestran en el portal ni en informes estadísticos.</p>
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label" for="nombre_apellido">Nombre y apellido</label><input class="form-control" name="nombre_apellido" id="nombre_apellido" value="{{ old('nombre_apellido') }}"></div>
                        <div class="col-md-4"><label class="form-label" for="telefono">Teléfono</label><input class="form-control" name="telefono" id="telefono" value="{{ old('telefono') }}"></div>
                        <div class="col-md-4"><label class="form-label" for="email">Correo electrónico</label><input class="form-control" type="email" name="email" id="email" value="{{ old('email') }}"></div>
                        <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="consentimiento_privacidad" id="consentimiento_privacidad" value="1" @checked(old('consentimiento_privacidad'))><label class="form-check-label" for="consentimiento_privacidad">Autorizo el uso de estos datos para el seguimiento administrativo de mi participación.</label></div></div>
                    </div>
                </div></div>

                <button class="btn btn-primary btn-lg" type="submit">Enviar participación</button>
            </form>
            @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const localidad = document.getElementById('localidad_id');
    const barrio = document.getElementById('barrio_id');
    const modalidad = document.getElementById('modalidad');
    const problema = document.getElementById('bloque-problematica');
    const propuesta = document.getElementById('bloque-propuesta');

    async function cargarBarrios() {
        barrio.innerHTML = '<option value="">Cargando...</option>';
        if (!localidad.value) {
            barrio.innerHTML = '<option value="">Seleccione una localidad...</option>';
            return;
        }
        const respuesta = await fetch(`{{ url('/barrios-por-localidad') }}?localidad_id=${encodeURIComponent(localidad.value)}`);
        const datos = await respuesta.json();
        barrio.innerHTML = '<option value="">Seleccione...</option>' + datos.map(item => `<option value="${item.id}">${item.nombre}</option>`).join('');
    }

    function ajustarModalidad() {
        const problemaIncluido = ['problematica', 'necesidad', 'problematica_y_propuesta'].includes(modalidad.value);
        const propuestaIncluida = ['propuesta', 'problematica_y_propuesta'].includes(modalidad.value);
        problema.classList.toggle('d-none', !problemaIncluido);
        propuesta.classList.toggle('d-none', !propuestaIncluida);
    }

    async function sha256(texto) {
        const datos = new TextEncoder().encode(texto);
        const buffer = await crypto.subtle.digest('SHA-256', datos);
        return Array.from(new Uint8Array(buffer)).map(byte => byte.toString(16).padStart(2, '0')).join('');
    }

    if (localidad) {
        localidad.addEventListener('change', cargarBarrios);
        modalidad.addEventListener('change', ajustarModalidad);
        ajustarModalidad();

        document.getElementById('participacion-form').addEventListener('submit', async (evento) => {
            evento.preventDefault();
            const form = evento.currentTarget;
            const huellaBase = [
                form.modalidad.value, form.localidad_id.value, form.barrio_id.value,
                form.categoria_id.value, form.descripcion_problematica.value,
                form.descripcion_propuesta.value, form.direccion_referencia.value,
            ].join('|');
            document.getElementById('huella-envio').value = await sha256(huellaBase);
            form.submit();
        });
    }
});
</script>
@endsection
