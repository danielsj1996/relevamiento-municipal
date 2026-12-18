<?php

namespace App\Http\Requests\Admin;

use App\Support\TenantContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateParticipacionEstadoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->tenantId();

        return [
            'estado_id' => [
                'required',
                'integer',
                Rule::exists('estados', 'id')->where('tenant_id', $tenantId),
            ],
            'observaciones' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
