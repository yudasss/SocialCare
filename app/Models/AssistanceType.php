<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AssistanceType extends Model
{
    use BelongsToOrganization, HasFactory, SoftDeletes;

    /**
     * Nama tabel database.
     *
     * @var string
     */
    protected $table = 'assistance_types';

    /**
     * Atribut yang dapat diisi secara mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'name',
        'slug',
        'category',
        'standard_amount',
        'description',
        'required_documents',
        'is_active',
    ];

    /**
     * Casting tipe data atribut.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'standard_amount' => 'decimal:2',
        'required_documents' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Relasi ke seluruh permohonan bantuan sosial dengan jenis ini.
     */
    public function applications(): HasMany
    {
        return $this->hasMany(AssistanceApplication::class, 'assistance_type_id');
    }

    /**
     * Scope untuk jenis bantuan yang aktif.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}

