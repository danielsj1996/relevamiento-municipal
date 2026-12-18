<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barrio;
use App\Models\Categoria;
use App\Models\Localidad;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminCatalogoController extends Controller
{
    public function index(): View
    {
        return view('admin.catalogos.index', [
            'localidades' => Localidad::withCount('barrios')->orderBy('nombre')->get(),
            'localidadesActivas' => Localidad::where('activa', true)->orderBy('nombre')->get(),
            'barrios' => Barrio::with('localidad')->orderBy('nombre')->get(),
            'categorias' => Categoria::orderBy('nombre')->get(),
        ]);
    }

    public function storeLocalidad(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255', 'unique:localidades,nombre'],
        ]);

        Localidad::create($datos);

        return $this->catalogoActualizado('La localidad fue creada.');
    }

    public function updateLocalidad(Request $request, Localidad $localidad): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255', Rule::unique('localidades', 'nombre')->ignore($localidad->id)],
        ]);

        $localidad->update($datos);

        return $this->catalogoActualizado('La localidad fue actualizada.');
    }

    public function toggleLocalidad(Localidad $localidad): RedirectResponse
    {
        $localidad->update(['activa' => ! $localidad->activa]);

        return $this->catalogoActualizado($localidad->activa
            ? 'La localidad fue habilitada.'
            : 'La localidad fue deshabilitada.');
    }

    public function storeBarrio(Request $request): RedirectResponse
    {
        $tenantId = app(TenantContext::class)->tenantId();

        $datos = $request->validate([
            'localidad_id' => [
                'required',
                'integer',
                Rule::exists('localidades', 'id')->where('activa', true),
                Rule::exists('tenant_localidades', 'localidad_id')->where('tenant_id', $tenantId),
            ],
            'nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('barrios', 'nombre')->where('localidad_id', $request->input('localidad_id')),
            ],
        ]);

        Barrio::create($datos);

        return $this->catalogoActualizado('El barrio fue creado.');
    }

    public function updateBarrio(Request $request, Barrio $barrio): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('barrios', 'nombre')
                    ->where('localidad_id', $barrio->localidad_id)
                    ->ignore($barrio->id),
            ],
        ]);

        $barrio->update($datos);

        return $this->catalogoActualizado('El barrio fue actualizado.');
    }

    public function toggleBarrio(Barrio $barrio): RedirectResponse
    {
        $barrio->update(['activo' => ! $barrio->activo]);

        return $this->catalogoActualizado($barrio->activo
            ? 'El barrio fue habilitado.'
            : 'El barrio fue deshabilitado.');
    }

    public function storeCategoria(Request $request): RedirectResponse
    {
        $tenantId = app(TenantContext::class)->tenantId();

        $datos = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categorias', 'nombre')->where('tenant_id', $tenantId),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        Categoria::create($datos);

        return $this->catalogoActualizado('La categoría fue creada.');
    }

    public function updateCategoria(Request $request, Categoria $categoria): RedirectResponse
    {
        $tenantId = app(TenantContext::class)->tenantId();

        $datos = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categorias', 'nombre')
                    ->where('tenant_id', $tenantId)
                    ->ignore($categoria->id),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        $categoria->update($datos);

        return $this->catalogoActualizado('La categoría fue actualizada.');
    }

    public function toggleCategoria(Categoria $categoria): RedirectResponse
    {
        $categoria->update(['activa' => ! $categoria->activa]);

        return $this->catalogoActualizado($categoria->activa
            ? 'La categoría fue habilitada.'
            : 'La categoría fue deshabilitada.');
    }

    private function catalogoActualizado(string $mensaje): RedirectResponse
    {
        return redirect()->route('admin.catalogos.index')->with('catalogo_actualizado', $mensaje);
    }
}
