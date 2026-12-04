<?php

namespace App\Traits;

use App\Models\Organization;
use App\Scopes\OrganizationScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToOrganization
{
    /**
     * Boot trait BelongsToOrganization.
     * Mendaftarkan OrganizationScope dan auto-fill organization_id saat create.
     */
    public static function bootBelongsToOrganization(): void
    {
        // 1. Terapkan Global Scope filter isolasi tenant
        static::addGlobalScope(new OrganizationScope());

        // 2. Saat menyimpan data baru, isi otomatis organization_id dari context user aktif
        static::creating(function ($model) {
            if (empty($model->organization_id) && Auth::check()) {
                $user = Auth::user();
                if (! empty($user->organization_id)) {
                    $model->organization_id = $user->organization_id;
                }
            }
        });
    }

    /**
     * Relasi ke model Organisasi pemilik data ini.
     *
     * @return BelongsTo<Organization, self>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}

