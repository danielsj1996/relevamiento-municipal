<?php

namespace App\Http\Requests;

use App\Support\TenantContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreParticipacionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $problematicas = ['problematica', 'necesidad', 'problematica_y_propuesta'];
        $propuestas = ['propuesta', 'problematica_y_propuesta'];
        $tenantId = app(TenantContext::class)->tenantId();
        $municipioId = app(TenantContext::class)->tenant()?->municipio_id;

        return [
            'modalidad' => ['required', Rule::in([
                'problematica',
                'necesidad',
                'propuesta',
                'problematica_y_propuesta',
            ])],
            'localidad_id' => [
                'required',
                'integer',
                Rule::exists('localidades', 'id')->where('activa', true),
                Rule::exists('localidades', 'id')->where(function ($query) use ($municipioId): void {
                    if ($municipioId !== null) {
                        $query->where(function ($query) use ($municipioId): void {
                            $query->where('municipio_id', $municipioId)->orWhereNull('municipio_id');
                        });
                    }
                }),
                Rule::exists('tenant_localidades', 'localidad_id')->where('tenant_id', $tenantId),
            ],
            'barrio_id' => [
                'required',
                'integer',
                Rule::exists('barrios', 'id')->where(function ($query): void {
                    if ($this->filled('localidad_id') && is_numeric($this->input('localidad_id'))) {
                        $query->where('localidad_id', $this->input('localidad_id'))
                            ->where('activo', true);
                    }
                }),
            ],
            'categoria_id' => [
                'required',
                'integer',
                Rule::exists('categorias', 'id')
                    ->where('activa', true)
                    ->where('tenant_id', $tenantId),
            ],
            'direccion_referencia' => ['nullable', 'string', 'max:255'],
            'latitud' => ['nullable', 'required_with:longitud', 'numeric', 'between:-90,90'],
            'longitud' => ['nullable', 'required_with:latitud', 'numeric', 'between:-180,180'],

            'titulo' => [Rule::requiredIf(fn () => in_array($this->input('modalidad'), $problematicas, true)), 'nullable', 'string', 'max:150'],
            'descripcion_problematica' => [Rule::requiredIf(fn () => in_array($this->input('modalidad'), $problematicas, true)), 'nullable', 'string', 'max:5000'],
            'antiguedad' => ['nullable', 'string', 'max:100'],
            'frecuencia' => ['nullable', 'string', 'max:100'],
            'cantidad_personas_afectadas' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'nivel_urgencia' => ['nullable', Rule::in(['baja', 'media', 'alta', 'critica'])],

            'descripcion_propuesta' => [Rule::requiredIf(fn () => in_array($this->input('modalidad'), $propuestas, true)), 'nullable', 'string', 'max:5000'],
            'prioridad' => ['nullable', Rule::in(['baja', 'media', 'alta', 'urgente'])],
            'observaciones_propuesta' => ['nullable', 'string', 'max:3000'],

            'nombre_apellido' => ['nullable', 'string', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'consentimiento_privacidad' => [
                'nullable',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $hayDatosPersonales = $this->filled('nombre_apellido')
                        || $this->filled('telefono')
                        || $this->filled('email');

                    if ($hayDatosPersonales && ! in_array($value, [1, '1', 'on', 'yes', true], true)) {
                        $fail('Debe aceptar la información de privacidad para proporcionar datos personales.');
                    }
                },
            ],

            'adjuntos' => ['nullable', 'array', 'max:4'],
            'adjuntos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'huella_envio' => ['required', 'string', 'size:64'],
        ];
    }

    public function messages(): array
    {
        return [
            'barrio_id.required' => 'Seleccione un barrio válido.',
            'barrio_id.exists' => 'El barrio seleccionado no pertenece a una localidad habilitada.',
            'consentimiento_privacidad.accepted' => 'Debe aceptar la información de privacidad para proporcionar datos personales.',
            'adjuntos.*.mimes' => 'Las fotos deben estar en formato JPG, PNG o WEBP.',
            'adjuntos.*.max' => 'Cada fotografía puede pesar como máximo 5 MB.',
            'latitud.required_with' => 'Seleccione ambas coordenadas o quite la ubicación del mapa.',
            'longitud.required_with' => 'Seleccione ambas coordenadas o quite la ubicación del mapa.',
        ];
    }
}
