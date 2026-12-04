@extends('portal.layout')
@section('title', 'Estadísticas públicas')
@section('content')
<section class="bg-white border-bottom py-5">
    <div class="container">
        <span class="home-eyebrow">Datos abiertos</span>
        <h1 class="display-5 fw-bold mt-2">Lo que aparece en las participaciones</h1>
        <p class="lead text-secondary mb-0">Consultá los temas y territorios mencionados por quienes eligieron participar.</p>
    </div>
</section>

<div class="container py-5">
    <div class="alert alert-info">
        Estas estadísticas reflejan participaciones voluntarias. No representan una encuesta ni una muestra de toda la población. No se muestran datos personales.
    </div>

    <form method="GET" action="{{ route('estadisticas') }}" class="card card-body border-0 shadow-sm mb-4">
        <div class="row g-3">
            <div class="col-md-3"><label class="form-label" for="desde">Desde</label><input class="form-control" type="date" name="desde" id="desde" value="{{ $filters['desde'] ?? '' }}"></div>
            <div class="col-md-3"><label class="form-label" for="hasta">Hasta</label><input class="form-control" type="date" name="hasta" id="hasta" value="{{ $filters['hasta'] ?? '' }}"></div>
            <div class="col-md-3"><label class="form-label" for="localidad_id">Localidad</label><select class="form-select" name="localidad_id" id="localidad_id" data-neighborhood-filter="barrio_id"><option value="">Todas</option>@foreach($localidades as $localidad)<option value="{{ $localidad->id }}" @selected(($filters['localidad_id'] ?? '') == $localidad->id)>{{ $localidad->nombre }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label" for="barrio_id">Barrio</label><select class="form-select" name="barrio_id" id="barrio_id"><option value="">Todos</option>@foreach($barrios as $barrio)<option value="{{ $barrio->id }}" data-localidad-id="{{ $barrio->localidad_id }}" @selected(($filters['barrio_id'] ?? '') == $barrio->id)>{{ $barrio->nombre }}</option>@endforeach</select>@error('barrio_id')<div class="text-danger small" role="alert">{{ $message }}</div>@enderror</div>
            <div class="col-md-4"><label class="form-label" for="categoria_id">Categoría</label><select class="form-select" name="categoria_id" id="categoria_id"><option value="">Todas</option>@foreach($categorias as $categoria)<option value="{{ $categoria->id }}" @selected(($filters['categoria_id'] ?? '') == $categoria->id)>{{ $categoria->nombre }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label" for="modalidad">Tipo de participación</label><select class="form-select" name="modalidad" id="modalidad"><option value="">Todos</option>@foreach(['problematica'=>'Problemática','necesidad'=>'Necesidad','propuesta'=>'Propuesta','problematica_y_propuesta'=>'Problemática y propuesta'] as $key=>$label)<option value="{{ $key }}" @selected(($filters['modalidad'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-4 d-flex align-items-end gap-2"><button class="btn btn-primary" type="submit">Aplicar filtros</button><a class="btn btn-outline-secondary" href="{{ route('estadisticas') }}">Limpiar</a></div>
        </div>
    </form>

    <div class="row g-3 mb-4">
        @foreach([['Participaciones', $report['total']], ['Problemáticas', $report['problematicas']], ['Propuestas', $report['propuestas']]] as [$label, $value])
            <div class="col-md-4"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="text-secondary">{{ $label }}</div><div class="display-6 fw-bold text-primary">{{ number_format($value, 0, ',', '.') }}</div></div></div></div>
        @endforeach
    </div>

    <div class="row g-4">
        @foreach([
            ['public-chart-category', 'Problemáticas por categoría'],
            ['public-chart-location', 'Participaciones por localidad'],
            ['public-chart-month', 'Evolución mensual'],
            ['public-chart-priority', 'Prioridades sugeridas'],
        ] as [$id, $title])
            <div class="col-lg-6"><section class="card border-0 shadow-sm h-100"><div class="card-body"><h2 class="h5">{{ $title }}</h2><div class="position-relative" style="height: 280px"><canvas id="{{ $id }}"></canvas></div></div></section></div>
        @endforeach
    </div>
    <div class="row g-4 mt-1">
        @foreach([
            ['Necesidades más frecuentes', $report['needs']],
            ['Propuestas por categoría', $report['proposal_categories']],
        ] as [$title, $rows])
            <div class="col-lg-6">
                <section class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h2 class="h5">{{ $title }}</h2>
                        @forelse($rows as $row)
                            <div class="d-flex justify-content-between border-bottom py-2"><span>{{ $row->nombre }}</span><strong>{{ $row->total }}</strong></div>
                        @empty
                            <p class="text-secondary mb-0">Sin datos para mostrar con estos filtros.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        @endforeach
    </div>
    @if($report['total'] === 0)
        <div class="alert alert-light border mt-4">Todavía no hay participaciones para mostrar con estos filtros.</div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const data = @json($chartData);

    [
        ['public-chart-category', 'bar', data.categories, '#4e86d9'],
        ['public-chart-location', 'bar', data.localities, '#56a6a1'],
        ['public-chart-month', 'line', data.monthly, 'rgba(13, 110, 253, .18)'],
        ['public-chart-priority', 'doughnut', data.priorities, ['#97c1f3', '#548ed2', '#f0ad4e', '#dc6a6a']],
    ].forEach(([id, type, values, color]) => {
        const canvas = document.getElementById(id);
        new window.Chart(canvas, {
            type,
            data: { labels: values.labels, datasets: [{ data: values.values, backgroundColor: color, borderColor: '#0d6efd', borderWidth: type === 'line' ? 2 : 0, fill: type === 'line', tension: .3 }] },
            options: { responsive: true, maintainAspectRatio: false, scales: type === 'doughnut' ? {} : { y: { beginAtZero: true, ticks: { precision: 0 } } } },
        });
    });
});
</script>
@endpush
