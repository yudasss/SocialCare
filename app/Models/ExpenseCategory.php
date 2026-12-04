<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpenseCategory extends Model
{
    use BelongsToOrganization, HasFactory;

    /**
     * Nama tabel database.
     *
     * @var string
     */
    protected $table = 'expense_categories';

    /**
     * Atribut yang dapat diisi secara mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'name',
        'code',
        'description',
    ];

    /**
     * Relasi ke seluruh pengeluaran yang menggunakan kategori ini.
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'expense_category_id');
    }
}

