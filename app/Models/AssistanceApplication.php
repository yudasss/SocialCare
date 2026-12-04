<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class AssistanceApplication extends Model
{
    use BelongsToOrganization, HasFactory, SoftDeletes;

    /**
     * Definisi 15 Status Resmi Siklus Permohonan Bantuan Sosial (Beneficiary Assistance Workflow)
     */
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_NEED_REVISION = 'need_revision';
    public const STATUS_VERIFICATION = 'verification';
    public const STATUS_SURVEY_SCHEDULED = 'survey_scheduled';
    public const STATUS_SURVEY_COMPLETED = 'survey_completed';
    public const STATUS_ASSESSMENT = 'assessment';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_WAITING_ALLOCATION = 'waiting_allocation';
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_DISTRIBUTED = 'distributed';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_WITHDRAWN = 'withdrawn';

    /**
     * Nama tabel database.
     *
     * @var string
     */
    protected $table = 'assistance_applications';

    /**
     * Atribut yang dapat diisi secara mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'beneficiary_id',
        'assistance_type_id',
        'donation_program_id',
        'application_code',
        'submission_date',
        'requested_amount',
        'approved_amount',
        'urgency_level',
        'reason_of_need',
        'status',
        'reviewed_by',
        'reviewed_at',
        'officer_notes',
        'rejection_reason',
    ];

    /**
     * Casting tipe data atribut.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'submission_date' => 'date',
        'requested_amount' => 'decimal:2',
        'approved_amount' => 'decimal:2',
        'reviewed_at' => 'datetime',
    ];

    /**
     * Relasi ke data induk penerima bantuan sosial.
     */
    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(Beneficiary::class, 'beneficiary_id');
    }

    /**
     * Relasi ke jenis bantuan sosial.
     */
    public function assistanceType(): BelongsTo
    {
        return $this->belongsTo(AssistanceType::class, 'assistance_type_id');
    }

    /**
     * Relasi ke program kampanye donasi pendana bantuan (jika dialokasikan).
     */
    public function donationProgram(): BelongsTo
    {
        return $this->belongsTo(DonationProgram::class, 'donation_program_id');
    }

    /**
     * Relasi ke staf/petugas penilai (reviewer).
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Relasi ke riwayat survei lapangan yang dilakukan petugas.
     */
    public function surveys(): HasMany
    {
        return $this->hasMany(BeneficiarySurvey::class, 'assistance_application_id');
    }

    /**
     * Relasi ke hasil survei lapangan terbaru.
     */
    public function latestSurvey(): HasOne
    {
        return $this->hasOne(BeneficiarySurvey::class, 'assistance_application_id')->latestOfMany();
    }

    /**
     * Relasi ke riwayat penilaian kelayakan formal.
     */
    public function assessments(): HasMany
    {
        return $this->hasMany(BeneficiaryAssessment::class, 'assistance_application_id');
    }

    /**
     * Relasi ke riwayat penilaian kelayakan formal terbaru.
     */
    public function latestAssessment(): HasOne
    {
        return $this->hasOne(BeneficiaryAssessment::class, 'assistance_application_id')->latestOfMany();
    }

    /**
     * Relasi ke riwayat transaksi penyaluran bantuan sosial.
     */
    public function distributions(): HasMany
    {
        return $this->hasMany(AssistanceDistribution::class, 'assistance_application_id');
    }

    /**
     * Relasi ke data penyaluran bantuan sosial terbaru.
     */
    public function latestDistribution(): HasOne
    {
        return $this->hasOne(AssistanceDistribution::class, 'assistance_application_id')->latestOfMany();
    }

    /**
     * Scope filter status pengajuan.
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Mengembalikan daftar label 15 status dalam Bahasa Indonesia.
     */
    public static function getStatusLabels(): array
    {
        return [
            self::STATUS_DRAFT => 'Draf Disimpan',
            self::STATUS_SUBMITTED => 'Pengajuan Dikirim',
            self::STATUS_UNDER_REVIEW => 'Pemeriksaan Berkas',
            self::STATUS_NEED_REVISION => 'Perlu Perbaikan Dokumen',
            self::STATUS_VERIFICATION => 'Verifikasi Administrasi',
            self::STATUS_SURVEY_SCHEDULED => 'Jadwal Survei Lapangan',
            self::STATUS_SURVEY_COMPLETED => 'Survei Lapangan Selesai',
            self::STATUS_ASSESSMENT => 'Penilaian Asesmen Kelayakan',
            self::STATUS_APPROVED => 'Pengajuan Disetujui',
            self::STATUS_WAITING_ALLOCATION => 'Menunggu Alokasi Bantuan',
            self::STATUS_SCHEDULED => 'Penyaluran Dijadwalkan',
            self::STATUS_DISTRIBUTED => 'Bantuan Disalurkan',
            self::STATUS_COMPLETED => 'Penerimaan Selesai & BAST',
            self::STATUS_REJECTED => 'Pengajuan Ditolak',
            self::STATUS_WITHDRAWN => 'Dibatalkan oleh Pemohon',
        ];
    }

    /**
     * Pengakses atribut lencana (badge) status pengajuan untuk UI Tailwind.
     */
    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            self::STATUS_DRAFT => ['bg' => 'bg-slate-100', 'text' => 'text-slate-700', 'border' => 'border-slate-200', 'label' => 'Draf Disimpan'],
            self::STATUS_SUBMITTED => ['bg' => 'bg-blue-50', 'text' => 'text-blue-700', 'border' => 'border-blue-200', 'label' => 'Pengajuan Dikirim'],
            self::STATUS_UNDER_REVIEW => ['bg' => 'bg-amber-50', 'text' => 'text-amber-700', 'border' => 'border-amber-200', 'label' => 'Pemeriksaan Berkas'],
            self::STATUS_NEED_REVISION => ['bg' => 'bg-orange-50', 'text' => 'text-orange-700', 'border' => 'border-orange-200', 'label' => 'Perlu Revisi Dokumen'],
            self::STATUS_VERIFICATION => ['bg' => 'bg-sky-50', 'text' => 'text-sky-700', 'border' => 'border-sky-200', 'label' => 'Verifikasi Administrasi'],
            self::STATUS_SURVEY_SCHEDULED => ['bg' => 'bg-indigo-50', 'text' => 'text-indigo-700', 'border' => 'border-indigo-200', 'label' => 'Jadwal Survei Lapangan'],
            self::STATUS_SURVEY_COMPLETED => ['bg' => 'bg-violet-50', 'text' => 'text-violet-700', 'border' => 'border-violet-200', 'label' => 'Survei Lapangan Selesai'],
            self::STATUS_ASSESSMENT => ['bg' => 'bg-purple-50', 'text' => 'text-purple-700', 'border' => 'border-purple-200', 'label' => 'Penilaian Kelayakan'],
            self::STATUS_APPROVED => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'border' => 'border-emerald-200', 'label' => 'Pengajuan Disetujui'],
            self::STATUS_WAITING_ALLOCATION => ['bg' => 'bg-cyan-50', 'text' => 'text-cyan-700', 'border' => 'border-cyan-200', 'label' => 'Menunggu Alokasi'],
            self::STATUS_SCHEDULED => ['bg' => 'bg-teal-50', 'text' => 'text-teal-700', 'border' => 'border-teal-200', 'label' => 'Penyaluran Dijadwalkan'],
            self::STATUS_DISTRIBUTED => ['bg' => 'bg-emerald-100', 'text' => 'text-emerald-800', 'border' => 'border-emerald-300', 'label' => 'Bantuan Disalurkan'],
            self::STATUS_COMPLETED => ['bg' => 'bg-emerald-200/80', 'text' => 'text-emerald-900', 'border' => 'border-emerald-400', 'label' => 'Selesai & BAST Sah'],
            self::STATUS_REJECTED => ['bg' => 'bg-rose-50', 'text' => 'text-rose-700', 'border' => 'border-rose-200', 'label' => 'Pengajuan Ditolak'],
            self::STATUS_WITHDRAWN => ['bg' => 'bg-slate-200', 'text' => 'text-slate-800', 'border' => 'border-slate-300', 'label' => 'Dibatalkan Pemohon'],
            default => ['bg' => 'bg-slate-100', 'text' => 'text-slate-700', 'border' => 'border-slate-200', 'label' => ucfirst(str_replace('_', ' ', $this->status))],
        };
    }

    /**
     * Memeriksa apakah pengajuan masih boleh diedit oleh Mustahik (hanya draf atau diminta revisi).
     */
    public function canBeEditedByBeneficiary(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_NEED_REVISION], true);
    }
}

