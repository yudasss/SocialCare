<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class OrganizationScope implements Scope
{
    /**
     * Terapkan scope filter pembatasan tenant ke query Builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        // Jika tidak ada user login atau user adalah Super Admin, lewati pembatasan tenant
        if (! Auth::check()) {
            return;
        }

        $user = Auth::user();

        // Super Admin memiliki hak akses global lintas seluruh yayasan/organisasi
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return;
        }

        // Jika user memiliki asosiasi organisasi, kunci query hanya untuk organisasinya
        if (! empty($user->organization_id)) {
            $builder->where($model->qualifyColumn('organization_id'), $user->organization_id);
        }
    }
}

