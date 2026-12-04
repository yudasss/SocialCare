<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DonationCategory extends Model
{
    use BelongsToOrganization, HasFactory, SoftDeletes;

    /**
     * Atribut yang dapat diisi mass assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'name',
        'slug',
        'description',
        'icon',
        'is_active',
    ];

    /**
     * Type casts atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Relasi ke seluruh program donasi di bawah kategori ini.
     *
     * @return HasMany<DonationProgram>
     */
    public function programs(): HasMany
    {
        return $this->hasMany(DonationProgram::class, 'donation_category_id');
    }
}

