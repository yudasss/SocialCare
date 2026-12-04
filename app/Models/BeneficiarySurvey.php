<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class BeneficiarySurvey extends Model
{
    use HasFactory;

    /**
     * Nama tabel database.
     *
     * @var string
     */
    protected $table = 'beneficiary_surveys';

    /**
     * Atribut yang dapat diisi secara mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'assistance_application_id',
        'surveyor_id',
        'survey_date',
        'location_address',
        'housing_score',
        'economic_score',
        'total_score',
        'recommendation',
        'field_findings',
        'survey_photos',
    ];

    /**
     * Casting tipe data atribut.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'survey_date' => 'date',
        'housing_score' => 'decimal:2',
        'economic_score' => 'decimal:2',
        'total_score' => 'decimal:2',
        'survey_photos' => 'array',
    ];

    /**
     * Appends atribut URL foto.
     *
     * @var list<string>
     */
    protected $appends = [
        'survey_photo_urls',
    ];

    /**
     * Relasi ke permohonan bantuan sosial terkait.
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(AssistanceApplication::class, 'assistance_application_id');
    }

    /**
     * Relasi ke Petugas Sosial yang melakukan survei lapangan.
     */
    public function surveyor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'surveyor_id');
    }

    /**
     * Accessor untuk mendapatkan daftar URL publik seluruh foto dokumentasi survei.
     *
     * @return list<string>
     */
    public function getSurveyPhotoUrlsAttribute(): array
    {
        if (empty($this->survey_photos) || ! is_array($this->survey_photos)) {
            return [];
        }

        return array_map(function ($path) {
            return Storage::disk('public')->url($path);
        }, $this->survey_photos);
    }
}

