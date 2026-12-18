<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TenantSetting;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantSettingController extends Controller
{
    public function edit(TenantContext $context): View
    {
        $tenant = $context->tenant();
        $settings = TenantSetting::firstOrCreate(
            ['tenant_id' => $context->tenantId()],
            [
                'public_name' => $tenant?->name ?? 'Relevamiento Vecinal',
                'institution_name' => $tenant?->name ?? 'Banda del Río Salí',
                'primary_color' => '#174b65',
                'secondary_color' => '#28a6a6',
            ]
        );

        return view('admin.apariencia.edit', [
            'settings' => $settings,
        ]);
    }

    public function update(Request $request, TenantContext $context): RedirectResponse
    {
        $datos = $request->validate([
            'public_name' => ['required', 'string', 'max:255'],
            'institution_name' => ['nullable', 'string', 'max:255'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'welcome_text' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:1000'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
        ]);

        TenantSetting::updateOrCreate(
            ['tenant_id' => $context->tenantId()],
            $datos
        );

        return redirect()
            ->route('admin.apariencia.edit')
            ->with('apariencia_actualizada', 'La identidad visual del portal fue actualizada.');
    }
}
