<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #233044; font-size: 11px; }
        h1 { color: #164a84; font-size: 22px; }
        h2 { font-size: 15px; margin-top: 24px; }
        .notice { background: #edf5ff; border: 1px solid #cfe2ff; padding: 10px; margin: 14px 0; }
        .metrics { width: 100%; margin: 16px 0; }
        .metrics td { border: 1px solid #dce3ec; padding: 10px; text-align: center; }
        .value { font-size: 18px; font-weight: bold; color: #0d6efd; }
        table.data { border-collapse: collapse; width: 100%; }
        table.data th, table.data td { border: 1px solid #dce3ec; padding: 6px; text-align: left; }
        table.data th { background: #edf2f8; }
        .muted { color: #657387; font-size: 9px; }
    </style>
</head>
<body>
    <h1>Estadísticas del Relevamiento Vecinal</h1>
    <p>Generado: {{ $generado->format('d/m/Y H:i') }}</p>
    <div class="notice">Datos basados en participaciones voluntarias. No representan una muestra estadística de toda la población. Este informe excluye datos personales.</div>

    <table class="metrics">
        <tr>
            <td>Participaciones<br><span class="value">{{ $report['total'] }}</span></td>
            <td>Problemáticas<br><span class="value">{{ $report['problematicas'] }}</span></td>
            <td>Propuestas<br><span class="value">{{ $report['propuestas'] }}</span></td>
            <td>Localidades<br><span class="value">{{ $report['localidades_con_participacion'] }}</span></td>
            <td>Barrios<br><span class="value">{{ $report['barrios_con_participacion'] }}</span></td>
        </tr>
    </table>

    <h2>Problemáticas por categoría</h2>
    <table class="data"><thead><tr><th>Categoría</th><th>Participaciones</th></tr></thead><tbody>
        @forelse($report['top_categories'] as $row)<tr><td>{{ $row->nombre }}</td><td>{{ $row->total }}</td></tr>@empty<tr><td colspan="2">Sin datos para mostrar.</td></tr>@endforelse
    </tbody></table>

    <h2>Participaciones por localidad</h2>
    <table class="data"><thead><tr><th>Localidad</th><th>Participaciones</th></tr></thead><tbody>
        @forelse($report['localities'] as $row)<tr><td>{{ $row->nombre }}</td><td>{{ $row->total }}</td></tr>@empty<tr><td colspan="2">Sin datos para mostrar.</td></tr>@endforelse
    </tbody></table>

    <h2>Participaciones por barrio</h2>
    <table class="data"><thead><tr><th>Barrio</th><th>Participaciones</th></tr></thead><tbody>
        @forelse($report['neighborhoods'] as $row)<tr><td>{{ $row->nombre }}</td><td>{{ $row->total }}</td></tr>@empty<tr><td colspan="2">Sin datos para mostrar.</td></tr>@endforelse
    </tbody></table>

    <h2>Prioridades sugeridas</h2>
    <table class="data"><thead><tr><th>Prioridad</th><th>Propuestas</th></tr></thead><tbody>
        @forelse($report['priorities'] as $row)<tr><td>{{ ucfirst($row->nombre) }}</td><td>{{ $row->total }}</td></tr>@empty<tr><td colspan="2">Sin datos para mostrar.</td></tr>@endforelse
    </tbody></table>

    <h2>Necesidades más frecuentes por categoría</h2>
    <table class="data"><thead><tr><th>Categoría</th><th>Participaciones</th></tr></thead><tbody>
        @forelse($report['needs'] as $row)<tr><td>{{ $row->nombre }}</td><td>{{ $row->total }}</td></tr>@empty<tr><td colspan="2">Sin datos para mostrar.</td></tr>@endforelse
    </tbody></table>

    <h2>Propuestas por categoría</h2>
    <table class="data"><thead><tr><th>Categoría</th><th>Participaciones con propuesta</th></tr></thead><tbody>
        @forelse($report['proposal_categories'] as $row)<tr><td>{{ $row->nombre }}</td><td>{{ $row->total }}</td></tr>@empty<tr><td colspan="2">Sin datos para mostrar.</td></tr>@endforelse
    </tbody></table>

    <p class="muted">Los resultados reflejan el conjunto de aportes recibidos en el período y filtros indicados; no constituyen una estimación de la población.</p>
</body>
</html>
