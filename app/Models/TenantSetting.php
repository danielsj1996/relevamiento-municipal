<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantSetting extends Model
{
    protected $fillable = [
        'tenant_id',
        'public_name',
        'institution_name',
        'logo_path',
        'primary_color',
        'secondary_color',
        'cover_image_path',
        'welcome_text',
        'contact_email',
        'contact_phone',
        'description',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
