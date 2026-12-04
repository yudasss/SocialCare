<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class DonationProgram extends Model
{
    use BelongsToOrganization, HasFactory, SoftDeletes;

    /**
     * Atribut yang dapat diisi mass assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'donation_category_id',
        'created_by',
        'title',
        'slug',
        'summary',
        'description',
        'target_amount',
        'collected_amount',
        'start_date',
        'end_date',
        'status',
        'featured_image',
        'is_published',
        'is_urgent',
    ];

    /**
     * Type casts atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_amount' => 'decimal:2',
            'collected_amount' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
            'is_published' => 'boolean',
            'is_urgent' => 'boolean',
        ];
    }

    /**
     * Relasi ke kategori donasi.
     *
     * @return BelongsTo<DonationCategory, self>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(DonationCategory::class, 'donation_category_id');
    }

    /**
     * Relasi ke staf/pengguna pembuat program.
     *
     * @return BelongsTo<User, self>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relasi ke seluruh donasi yang disalurkan ke program ini.
     *
     * @return HasMany<Donation, self>
     */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    /**
     * Relasi ke alokasi dana dari program donasi ini.
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(FundAllocation::class);
    }

    /**
     * Relasi ke catatan pengeluaran terkait program ini.
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * Relasi ke transaksi buku besar keuangan program ini.
     */
    public function fundTransactions(): HasMany
    {
        return $this->hasMany(FundTransaction::class);
    }

    /**
     * Accessor: Persentase progress pengumpulan donasi (0% - 100%+).
     */
    public function getProgressPercentageAttribute(): float
    {
        if ((float) $this->target_amount <= 0) {
            return 0.0;
        }

        $percentage = ((float) $this->collected_amount / (float) $this->target_amount) * 100;

        return round($percentage, 2);
    }

    /**
     * Accessor: Sisa hari sebelum program berakhir.
     */
    public function getDaysRemainingAttribute(): ?int
    {
        if (! $this->end_date) {
            return null; // Tanpa batas waktu (Open-ended program)
        }

        $today = Carbon::today();
        $end = Carbon::parse($this->end_date);

        if ($today->gt($end)) {
            return 0;
        }

        return (int) $today->diffInDays($end);
    }

    /**
     * Accessor: Memeriksa apakah program telah melewati batas tanggal berakhir.
     */
    public function getIsExpiredAttribute(): bool
    {
        if (! $this->end_date) {
            return false;
        }

        return Carbon::today()->gt(Carbon::parse($this->end_date));
    }

    /**
     * Accessor: URL lengkap gambar unggulan program donasi.
     */
    public function getFeaturedImageUrlAttribute(): ?string
    {
        if (! $this->featured_image) {
            return null;
        }

        return Storage::disk('public')->url($this->featured_image);
    }

    /**
     * Accessor: URL gambar program yang aman tampil ke publik (foto unggulan atau fallback kategori).
     */
    public function getDisplayImageUrlAttribute(): string
    {
        if ($this->featured_image_url) {
            return $this->featured_image_url;
        }

        $fallbackByCategory = [
            'beasiswa-pendidikan-yatim' => 'images/card-education.jpg',
            'layanan-kesehatan-lansia' => 'images/card-healthcare.jpg',
            'bantuan-sembako-pangan' => 'images/card-food.jpg',
        ];

        $catSlug = $this->category?->slug ?? '';
        if (isset($fallbackByCategory[$catSlug])) {
            return asset($fallbackByCategory[$catSlug]);
        }

        $title = strtolower((string) $this->title);
        if (str_contains($title, 'beasiswa') || str_contains($title, 'pendidikan') || str_contains($title, 'yatim') || str_contains($title, 'sekolah')) {
            return asset('images/card-education.jpg');
        }
        if (str_contains($title, 'sehat') || str_contains($title, 'obat') || str_contains($title, 'lansia') || str_contains($title, 'medis')) {
            return asset('images/card-healthcare.jpg');
        }

        return asset('images/card-food.jpg');
    }

    /**
     * Scope: Hanya menampilkan program yang aktif dan dipublikasikan.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->where('status', 'active');
    }
}

