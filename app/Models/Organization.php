<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Organization extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Atribut yang dapat diisi secara mass assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'email',
        'phone',
        'address',
        'city',
        'province',
        'postal_code',
        'legal_number',
        'logo_path',
        'status',
        'settings',
    ];

    /**
     * Type casting atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'settings' => 'array',
        ];
    }

    /**
     * Relasi ke seluruh pengguna yang bernaung di bawah organisasi ini.
     *
     * @return HasMany<User>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Relasi ke seluruh program donasi yang diselenggarakan organisasi ini.
     *
     * @return HasMany<DonationProgram>
     */
    public function programs(): HasMany
    {
        return $this->hasMany(DonationProgram::class);
    }

    /**
     * Relasi ke seluruh transaksi donasi yang masuk ke organisasi ini.
     *
     * @return HasMany<Donation>
     */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    /**
     * Relasi ke seluruh data penerima bantuan yang terdata di organisasi ini.
     *
     * @return HasMany<Beneficiary>
     */
    public function beneficiaries(): HasMany
    {
        return $this->hasMany(Beneficiary::class);
    }

    /**
     * Relasi ke seluruh jenis bantuan sosial yang disediakan organisasi ini.
     *
     * @return HasMany<AssistanceType>
     */
    public function assistanceTypes(): HasMany
    {
        return $this->hasMany(AssistanceType::class);
    }

    /**
     * Relasi ke seluruh pengajuan bantuan sosial pada organisasi ini.
     *
     * @return HasMany<AssistanceApplication>
     */
    public function assistanceApplications(): HasMany
    {
        return $this->hasMany(AssistanceApplication::class);
    }

    /**
     * Memeriksa apakah organisasi dalam status aktif.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Scope untuk memfilter organisasi yang aktif.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Mengambil nilai pengaturan tertentu dari JSON settings.
     */
    public function getSetting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings, $key, $default);
    }

    /**
     * Mengambil URL publik logo organisasi jika tersedia.
     */
    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }
}

