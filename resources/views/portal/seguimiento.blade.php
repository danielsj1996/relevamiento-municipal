@extends('portal.layout')
@section('title', 'Seguimiento de participación')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h1 class="mb-3">Seguimiento de participación</h1>

            <div class="card mb-4">
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Código</dt>
                        <dd class="col-sm-8"><code>{{ $participacion->codigo_seguimiento }}</code></dd>
                        <dt class="col-sm-4">Estado actual</dt>
                        <dd class="col-sm-8"><x-status-badge :status="$participacion->estado?->nombre ?? 'Sin estado'" /></dd>
                        <dt class="col-sm-4">Fecha de recepción</dt>
                        <dd class="col-sm-8">{{ $participacion->recibida_at?->format('d/m/Y H:i') }}</dd>
                        <dt class="col-sm-4">Localidad y barrio</dt>
                        <dd class="col-sm-8">{{ $participacion->localidad?->nombre }} · {{ $participacion->barrio?->nombre }}</dd>
                        <dt class="col-sm-4">Categoría</dt>
                        <dd class="col-sm-8">{{ $participacion->categoria?->nombre }}</dd>
                        @if($participacion->problematica)
                            <dt class="col-sm-4">Título</dt>
                            <dd class="col-sm-8">{{ $participacion->problematica->titulo }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            <h2 class="h5">Historial público</h2>
            <div class="list-group">
                @forelse($participacion->historialEstados as $historial)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <strong><x-status-badge :status="$historial->estado?->nombre ?? 'Sin estado'" /></strong>
                            <small class="text-secondary">{{ $historial->registrado_at?->format('d/m/Y H:i') }}</small>
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-secondary">Aún no hay cambios registrados.</div>
                @endforelse
            </div>

            <p class="text-secondary small mt-4">El código permite consultar esta participación sin publicar datos personales. Conservalo en un lugar privado.</p>
        </div>
    </div>
</div>
@endsection
