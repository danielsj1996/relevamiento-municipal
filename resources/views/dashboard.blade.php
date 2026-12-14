<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dashboard de participación</h2>
                <p class="text-sm text-gray-500 mt-1">Resumen de aportes vecinales voluntarios.</p>
            </div>
            <div class="flex gap-2">
                <a class="rounded bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800" href="{{ route('admin.reportes.excel', $filters) }}">Exportar Excel (CSV)</a>
                <a class="rounded bg-red-700 px-4 py-2 text-sm font-medium text-white hover:bg-red-800" href="{{ route('admin.reportes.pdf', $filters) }}">Descargar PDF</a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <form method="GET" action="{{ route('dashboard') }}" class="rounded-lg bg-white p-4 shadow">
                <h3 class="font-semibold mb-3">Filtrar indicadores</h3>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <label class="text-sm">Desde<input class="mt-1 w-full rounded border-gray-300" type="date" name="desde" value="{{ $filters['desde'] ?? '' }}"></label>
                    <label class="text-sm">Hasta<input class="mt-1 w-full rounded border-gray-300" type="date" name="hasta" value="{{ $filters['hasta'] ?? '' }}"></label>
                    <label class="text-sm">Localidad<select class="mt-1 w-full rounded border-gray-300" id="localidad_id" name="localidad_id" data-neighborhood-filter="barrio_id"><option value="">Todas</option>@foreach($localidades as $localidad)<option value="{{ $localidad->id }}" @selected(($filters['localidad_id'] ?? '') == $localidad->id)>{{ $localidad->nombre }}</option>@endforeach</select></label>
                    <label class="text-sm">Barrio<select class="mt-1 w-full rounded border-gray-300" id="barrio_id" name="barrio_id"><option value="">Todos</option>@foreach($barrios as $barrio)<option value="{{ $barrio->id }}" data-localidad-id="{{ $barrio->localidad_id }}" @selected(($filters['barrio_id'] ?? '') == $barrio->id)>{{ $barrio->nombre }}</option>@endforeach</select>@error('barrio_id')<span class="text-sm text-red-600" role="alert">{{ $message }}</span>@enderror</label>
                    <label class="text-sm">Categoría<select class="mt-1 w-full rounded border-gray-300" name="categoria_id"><option value="">Todas</option>@foreach($categorias as $categoria)<option value="{{ $categoria->id }}" @selected(($filters['categoria_id'] ?? '') == $categoria->id)>{{ $categoria->nombre }}</option>@endforeach</select></label>
                    <label class="text-sm">Tipo<select class="mt-1 w-full rounded border-gray-300" name="modalidad"><option value="">Todos</option>@foreach(['problematica'=>'Problemática','necesidad'=>'Necesidad','propuesta'=>'Propuesta','problematica_y_propuesta'=>'Problemática y propuesta'] as $key=>$label)<option value="{{ $key }}" @selected(($filters['modalidad'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
                    <label class="text-sm">Estado<select class="mt-1 w-full rounded border-gray-300" name="estado_id"><option value="">Todos</option>@foreach($estados as $estado)<option value="{{ $estado->id }}" @selected(($filters['estado_id'] ?? '') == $estado->id)>{{ $estado->nombre }}</option>@endforeach</select></label>
                </div>
                <div class="mt-4 flex gap-2"><button class="rounded bg-blue-700 px-4 py-2 text-white" type="submit">Aplicar filtros</button><a class="rounded bg-gray-100 px-4 py-2 text-gray-700" href="{{ route('dashboard') }}">Limpiar</a></div>
            </form>

            <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
                @foreach([
                    ['Participaciones', $report['total'], 'bg-blue-50 text-blue-800'],
                    ['Problemáticas', $report['problematicas'], 'bg-amber-50 text-amber-800'],
                    ['Propuestas', $report['propuestas'], 'bg-emerald-50 text-emerald-800'],
                    ['Localidades', $report['localidades_con_participacion'], 'bg-violet-50 text-violet-800'],
                    ['Barrios', $report['barrios_con_participacion'], 'bg-cyan-50 text-cyan-800'],
                ] as [$label, $value, $color])
                    <div class="rounded-xl p-4 shadow-sm {{ $color }}">
                        <div class="text-sm font-medium">{{ $label }}</div>
                        <div class="mt-2 text-3xl font-bold">{{ number_format($value, 0, ',', '.') }}</div>
                    </div>
                @endforeach
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                @foreach([
                    ['chart-categorias', 'Problemáticas por categoría'],
                    ['chart-localidades', 'Participaciones por localidad'],
                    ['chart-barrios', 'Participaciones por barrio'],
                    ['chart-evolucion', 'Evolución mensual'],
                    ['chart-tipos', 'Problemáticas y propuestas'],
                    ['chart-prioridades', 'Prioridades sugeridas'],
                ] as [$id, $title])
                    <section class="rounded-lg bg-white p-5 shadow">
                        <h3 class="mb-4 font-semibold">{{ $title }}</h3>
                        <div class="relative h-64"><canvas id="{{ $id }}"></canvas></div>
                        @if($report['total'] === 0)<p class="mt-2 text-sm text-gray-500">Aún no hay participaciones para mostrar con estos filtros.</p>@endif
                    </section>
                @endforeach
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                @foreach([
                    ['Necesidades más frecuentes', $report['needs']],
                    ['Propuestas por categoría', $report['proposal_categories']],
                ] as [$title, $rows])
                    <section class="rounded-lg bg-white p-5 shadow">
                        <h3 class="mb-4 font-semibold">{{ $title }}</h3>
                        <ul class="divide-y divide-gray-100">
                            @forelse($rows as $row)
                                <li class="flex justify-between gap-4 py-2 text-sm"><span>{{ $row->nombre }}</span><strong>{{ $row->total }}</strong></li>
                            @empty
                                <li class="py-2 text-sm text-gray-500">Sin datos para mostrar con estos filtros.</li>
                            @endforelse
                        </ul>
                    </section>
                @endforeach
            </div>

            @unless($isConsulta)
            <section class="rounded-lg bg-white p-5 shadow">
                <div class="mb-4 flex items-center justify-between"><h3 class="font-semibold">Participaciones recientes</h3><a class="text-sm font-medium text-blue-700" href="{{ route('admin.participaciones.index') }}">Ver todas</a></div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead><tr class="text-left text-gray-500"><th class="py-2 pr-4">Fecha</th><th class="py-2 pr-4">Título</th><th class="py-2 pr-4">Territorio</th><th class="py-2 pr-4">Categoría</th><th class="py-2 pr-4">Estado</th><th></th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                        @forelse($report['recent'] as $participacion)
                            <tr><td class="py-3 pr-4 whitespace-nowrap">{{ $participacion->recibida_at->format('d/m/Y') }}</td><td class="py-3 pr-4">{{ $participacion->problematica?->titulo ?? ucfirst(str_replace('_', ' ', $participacion->modalidad)) }}</td><td class="py-3 pr-4">{{ $participacion->localidad?->nombre }} · {{ $participacion->barrio?->nombre }}</td><td class="py-3 pr-4">{{ $participacion->categoria?->nombre }}</td><td class="py-3 pr-4"><x-status-badge :status="$participacion->estado?->nombre ?? 'Sin estado'" /></td><td><a class="text-blue-700" href="{{ route('admin.participaciones.show', $participacion) }}">Detalle</a></td></tr>
                        @empty
                            <tr><td colspan="6" class="py-5 text-center text-gray-500">Todavía no hay participaciones registradas.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
            @endunless

            <p class="text-center text-xs text-gray-500">Los datos corresponden a participaciones voluntarias y no son una muestra representativa de toda la población.</p>
        </div>
    </div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const datasets = @json($chartData);

    const makeChart = (id, type, data, color) => {
        const canvas = document.getElementById(id);
        if (!canvas) return;
        new window.Chart(canvas, {
            type,
            data: {
                labels: data.labels,
                datasets: [{ data: data.values, backgroundColor: color, borderColor: '#0d6efd', borderWidth: type === 'line' ? 2 : 0, fill: type === 'line', tension: .3 }],
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: type === 'doughnut' } }, scales: type === 'doughnut' ? {} : { y: { beginAtZero: true, ticks: { precision: 0 } } } },
        });
    };

    makeChart('chart-categorias', 'bar', datasets.categories, '#4e86d9');
    makeChart('chart-localidades', 'bar', datasets.localities, '#56a6a1');
    makeChart('chart-barrios', 'bar', datasets.neighborhoods, '#8b72c7');
    makeChart('chart-evolucion', 'line', datasets.monthly, 'rgba(13, 110, 253, .18)');
    makeChart('chart-tipos', 'doughnut', datasets.types, ['#f0ad4e', '#38a169']);
    makeChart('chart-prioridades', 'doughnut', datasets.priorities, ['#97c1f3', '#548ed2', '#f0ad4e', '#dc6a6a']);
});
</script>
</x-app-layout>
