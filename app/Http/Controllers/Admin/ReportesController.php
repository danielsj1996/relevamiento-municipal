<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barrio;
use App\Models\Categoria;
use App\Models\Estado;
use App\Models\Localidad;
use App\Models\Participacion;
use App\Models\User;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportesController extends Controller
{
    public function dashboard(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $report = $this->buildReport($filters);

        $report['recent'] = $request->user()->hasRole(User::ROLE_CONSULTA)
            ? collect()
            : $this->participationsQuery($filters)
                ->with(['localidad', 'barrio', 'categoria', 'estado', 'problematica'])
                ->latest('recibida_at')
                ->limit(8)
                ->get();

        return view('dashboard', [
            'report' => $report,
            'chartData' => $this->chartData($report),
            'filters' => $filters,
            'isConsulta' => $request->user()->hasRole(User::ROLE_CONSULTA),
            'localidades' => Localidad::orderBy('nombre')->get(),
            'barrios' => Barrio::orderBy('nombre')->get(),
            'categorias' => Categoria::orderBy('nombre')->get(),
            'estados' => Estado::orderBy('orden')->get(),
        ]);
    }

    public function publicas(Request $request): View
    {
        $filters = $this->validatedFilters($request, true);
        $report = $this->buildReport($filters);

        return view('portal.estadisticas', [
            'report' => $report,
            'chartData' => $this->chartData($report),
            'filters' => $filters,
            'localidades' => Localidad::where('activa', true)->orderBy('nombre')->get(),
            'barrios' => Barrio::where('activo', true)->orderBy('nombre')->get(),
            'categorias' => Categoria::where('activa', true)->orderBy('nombre')->get(),
        ]);
    }

    public function excel(Request $request): StreamedResponse
    {
        $report = $this->buildReport($this->validatedFilters($request));
        $filename = 'estadisticas-relevamiento-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($report): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Tipo', 'Elemento', 'Cantidad'], ';');

            foreach ($report['top_categories'] as $row) {
                fputcsv($stream, ['Categoría', $row->nombre, $row->total], ';');
            }
            foreach ($report['localities'] as $row) {
                fputcsv($stream, ['Localidad', $row->nombre, $row->total], ';');
            }
            foreach ($report['neighborhoods'] as $row) {
                fputcsv($stream, ['Barrio', $row->nombre, $row->total], ';');
            }
            foreach ($report['monthly'] as $row) {
                fputcsv($stream, ['Mes', $row['label'], $row['total']], ';');
            }
            foreach ($report['priorities'] as $row) {
                fputcsv($stream, ['Prioridad', $row->nombre, $row->total], ';');
            }
            foreach ($report['needs'] as $row) {
                fputcsv($stream, ['Necesidad', $row->nombre, $row->total], ';');
            }
            foreach ($report['proposal_categories'] as $row) {
                fputcsv($stream, ['Propuesta por categoría', $row->nombre, $row->total], ';');
            }

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function pdf(Request $request)
    {
        $report = $this->buildReport($this->validatedFilters($request));

        return Pdf::loadView('admin.reportes.pdf', [
            'report' => $report,
            'filters' => $request->query(),
            'generado' => now(),
        ])->setPaper('a4', 'landscape')
            ->download('estadisticas-relevamiento-'.now()->format('Ymd-His').'.pdf');
    }

    private function validatedFilters(Request $request, bool $public = false): array
    {
        $tenantId = app(TenantContext::class)->tenantId();

        $rules = [
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'localidad_id' => [
                'nullable',
                'integer',
                Rule::exists('tenant_localidades', 'localidad_id')->where('tenant_id', $tenantId),
            ],
            'barrio_id' => [
                'nullable',
                'integer',
                Rule::exists('barrios', 'id')->where(function ($query) use ($request): void {
                    if ($request->filled('localidad_id') && is_numeric($request->input('localidad_id'))) {
                        $query->where('localidad_id', $request->input('localidad_id'));
                    }

                    $query->whereExists(function ($subquery) {
                        $subquery->selectRaw('1')
                            ->from('tenant_localidades')
                            ->whereColumn('tenant_localidades.localidad_id', 'barrios.localidad_id')
                            ->where('tenant_localidades.tenant_id', app(TenantContext::class)->tenantId());
                    });
                }),
            ],
            'categoria_id' => [
                'nullable',
                'integer',
                Rule::exists('categorias', 'id')->where('tenant_id', $tenantId),
            ],
            'modalidad' => ['nullable', Rule::in([
                'problematica', 'necesidad', 'propuesta', 'problematica_y_propuesta',
            ])],
        ];

        if (! $public) {
            $rules['estado_id'] = [
                'nullable',
                'integer',
                Rule::exists('estados', 'id')->where('tenant_id', $tenantId),
            ];
        }

        return $request->validate($rules, [
            'barrio_id.exists' => 'El barrio seleccionado no pertenece a la localidad elegida.',
        ]);
    }

    private function participationsQuery(array $filters)
    {
        return Participacion::query()
            ->when(isset($filters['desde']), fn ($query) => $query->whereDate('recibida_at', '>=', $filters['desde']))
            ->when(isset($filters['hasta']), fn ($query) => $query->whereDate('recibida_at', '<=', $filters['hasta']))
            ->when(isset($filters['localidad_id']), fn ($query) => $query->where('participaciones.localidad_id', $filters['localidad_id']))
            ->when(isset($filters['barrio_id']), fn ($query) => $query->where('participaciones.barrio_id', $filters['barrio_id']))
            ->when(isset($filters['categoria_id']), fn ($query) => $query->where('participaciones.categoria_id', $filters['categoria_id']))
            ->when(isset($filters['modalidad']), fn ($query) => $query->where('participaciones.modalidad', $filters['modalidad']))
            ->when(isset($filters['estado_id']), fn ($query) => $query->where('participaciones.estado_id', $filters['estado_id']));
    }

    private function buildReport(array $filters): array
    {
        $query = $this->participationsQuery($filters);
        $total = (clone $query)->count();
        $problematicas = (clone $query)
            ->where('modalidad', '!=', 'necesidad')
            ->whereHas('problematica')
            ->count();
        $propuestas = (clone $query)->whereHas('propuesta')->count();

        $topCategories = $this->groupedCount(
            (clone $query)->where('modalidad', '!=', 'necesidad')->whereHas('problematica'),
            'categorias',
            'categoria_id',
            'nombre'
        );
        $localities = $this->groupedCount(clone $query, 'localidades', 'localidad_id', 'nombre');
        $neighborhoods = $this->groupedCount(clone $query, 'barrios', 'barrio_id', 'nombre');

        $priorities = (clone $query)
            ->join('propuestas', 'propuestas.participacion_id', '=', 'participaciones.id')
            ->whereNotNull('propuestas.prioridad')
            ->select('propuestas.prioridad as nombre')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('propuestas.prioridad')
            ->orderByDesc('total')
            ->get();

        $needs = $this->groupedCount(
            (clone $query)->where('modalidad', 'necesidad'),
            'categorias',
            'categoria_id',
            'nombre'
        );

        $proposalCategories = $this->groupedCount(
            (clone $query)->whereHas('propuesta'),
            'categorias',
            'categoria_id',
            'nombre'
        );

        return [
            'total' => $total,
            'problematicas' => $problematicas,
            'propuestas' => $propuestas,
            'localidades_con_participacion' => (clone $query)->distinct()->count('localidad_id'),
            'barrios_con_participacion' => (clone $query)->whereNotNull('barrio_id')->distinct()->count('barrio_id'),
            'top_categories' => $topCategories,
            'localities' => $localities,
            'neighborhoods' => $neighborhoods,
            'needs' => $needs,
            'proposal_categories' => $proposalCategories,
            'priorities' => $priorities,
            'monthly' => $this->monthlyCounts(clone $query, $filters),
        ];
    }

    private function groupedCount($query, string $table, string $foreignKey, string $labelColumn)
    {
        return $query->join($table, 'participaciones.'.$foreignKey, '=', $table.'.id')
            ->select($table.'.'.$labelColumn.' as nombre')
            ->selectRaw('COUNT(*) as total')
            ->groupBy($table.'.id', $table.'.'.$labelColumn)
            ->orderByDesc('total')
            ->limit(10)
            ->get();
    }

    private function monthlyCounts($query, array $filters): array
    {
        if (! isset($filters['desde']) && ! isset($filters['hasta'])) {
            $query->where('recibida_at', '>=', now()->subMonths(11)->startOfMonth());
        }

        $driver = DB::connection()->getDriverName();
        $periodExpression = $driver === 'sqlite'
            ? "strftime('%Y-%m', recibida_at)"
            : "DATE_FORMAT(recibida_at, '%Y-%m')";

        $rows = $query->selectRaw($periodExpression.' as periodo')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('periodo')
            ->orderBy('periodo')
            ->get()
            ->keyBy('periodo');

        $months = [];
        $start = isset($filters['desde'])
            ? Carbon::parse($filters['desde'])->startOfMonth()
            : (isset($filters['hasta'])
                ? Carbon::parse($filters['hasta'])->subMonths(11)->startOfMonth()
                : now()->subMonths(11)->startOfMonth());
        $end = isset($filters['hasta'])
            ? Carbon::parse($filters['hasta'])->startOfMonth()
            : now()->startOfMonth();

        for ($month = $start; $month <= $end; $month = $month->copy()->addMonth()) {
            $key = $month->format('Y-m');
            $months[] = [
                'label' => $month->translatedFormat('M Y'),
                'total' => (int) ($rows->get($key)->total ?? 0),
            ];
        }

        return $months;
    }

    private function chartData(array $report): array
    {
        return [
            'categories' => [
                'labels' => $report['top_categories']->pluck('nombre')->values(),
                'values' => $report['top_categories']->pluck('total')->map(fn ($value) => (int) $value)->values(),
            ],
            'localities' => [
                'labels' => $report['localities']->pluck('nombre')->values(),
                'values' => $report['localities']->pluck('total')->map(fn ($value) => (int) $value)->values(),
            ],
            'neighborhoods' => [
                'labels' => $report['neighborhoods']->pluck('nombre')->values(),
                'values' => $report['neighborhoods']->pluck('total')->map(fn ($value) => (int) $value)->values(),
            ],
            'monthly' => [
                'labels' => collect($report['monthly'])->pluck('label')->values(),
                'values' => collect($report['monthly'])->pluck('total')->map(fn ($value) => (int) $value)->values(),
            ],
            'priorities' => [
                'labels' => $report['priorities']->pluck('nombre')->values(),
                'values' => $report['priorities']->pluck('total')->map(fn ($value) => (int) $value)->values(),
            ],
            'types' => [
                'labels' => ['Problemáticas', 'Propuestas'],
                'values' => [$report['problematicas'], $report['propuestas']],
            ],
        ];
    }
}
