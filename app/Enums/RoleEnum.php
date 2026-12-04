<?php

namespace App\Enums;

enum RoleEnum: string
{
    // 5 Role Utama Bawaan Platform
    case SUPER_ADMIN_PLATFORM = 'Super Admin Platform';
    case ADMIN_ORGANISASI = 'Admin Organisasi';
    case PETUGAS_SOSIAL = 'Petugas Sosial';
    case DONATUR = 'Donatur';
    case PENERIMA_BANTUAN = 'Penerima Bantuan';

    // 5 Role Tambahan Komersial & Separation of Duties (SoD)
    case FINANCE = 'Finance / Bendahara';
    case VERIFIKATOR_DONASI = 'Verifikator Donasi';
    case MANAJER_PROGRAM = 'Manajer Program';
    case AUDITOR = 'Auditor';
    case RELAWAN = 'Relawan';

    /**
     * Mengambil seluruh nilai role dalam format array string.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Mengambil daftar role internal organisasi yayasan (non-platform & non-publik).
     *
     * @return list<string>
     */
    public static function organizationStaffRoles(): array
    {
        return [
            self::ADMIN_ORGANISASI->value,
            self::PETUGAS_SOSIAL->value,
            self::FINANCE->value,
            self::VERIFIKATOR_DONASI->value,
            self::MANAJER_PROGRAM->value,
            self::AUDITOR->value,
            self::RELAWAN->value,
        ];
    }
}
