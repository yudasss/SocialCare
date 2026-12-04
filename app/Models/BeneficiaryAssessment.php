<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BeneficiaryAssessment extends Model
{
    use HasFactory;

    /**
     * Nama tabel database.
     *
     * @var string
     */
    protected $table = 'beneficiary_assessments';

    /**
     * Atribut yang dapat diisi secara mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'assistance_application_id',
        'assessor_id',
        'final_score',
        'eligibility_decision',
        'assessment_summary',
        'assessed_at',
    ];

    /**
     * Casting tipe data atribut.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'final_score' => 'decimal:2',
        'assessed_at' => 'datetime',
    ];

    /**
     * Relasi ke permohonan bantuan sosial terkait.
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(AssistanceApplication::class, 'assistance_application_id');
    }

    /**
     * Relasi ke penilai kelayakan formal (Assessor).
     */
    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessor_id');
    }
}

