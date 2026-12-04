<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemCategory extends Model
{
    use BelongsToOrganization, HasFactory, SoftDeletes;

    /**
     * Nama tabel database.
     *
     * @var string
     */
    protected $table = 'item_categories';

    /**
     * Atribut yang dapat diisi mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'name',
        'slug',
        'description',
    ];

    /**
     * Relasi ke seluruh barang donasi dalam kategori ini.
     */
    public function items(): HasMany
    {
        return $this->hasMany(DonationItem::class, 'item_category_id');
    }
}

