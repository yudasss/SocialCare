<?php

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Buat seluruh Permissions untuk guard 'web'
        foreach (PermissionEnum::values() as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // 3. Petakan Permissions ke 10 Role Resmi Sistem

        // Role 1: Super Admin Platform (Hak akses mutlak seluruh platform SaaS)
        $superAdmin = Role::firstOrCreate(['name' => RoleEnum::SUPER_ADMIN_PLATFORM->value, 'guard_name' => 'web']);
        $superAdmin->syncPermissions(PermissionEnum::values());

        // Role 2: Admin Organisasi (Pengelola penuh operasional yayasan/organisasi)
        $adminOrganisasi = Role::firstOrCreate(['name' => RoleEnum::ADMIN_ORGANISASI->value, 'guard_name' => 'web']);
        $adminOrganisasi->syncPermissions([
            PermissionEnum::USERS_VIEW->value,
            PermissionEnum::USERS_CREATE->value,
            PermissionEnum::USERS_UPDATE->value,
            PermissionEnum::USERS_DELETE->value,
            PermissionEnum::ROLES_MANAGE->value,
            PermissionEnum::ORGANIZATIONS_VIEW->value,
            PermissionEnum::ORGANIZATIONS_MANAGE->value,
            PermissionEnum::PROGRAMS_VIEW->value,
            PermissionEnum::PROGRAMS_CREATE->value,
            PermissionEnum::PROGRAMS_UPDATE->value,
            PermissionEnum::PROGRAMS_PUBLISH->value,
            PermissionEnum::PROGRAMS_DELETE->value,
            PermissionEnum::DONORS_VIEW->value,
            PermissionEnum::DONATIONS_VIEW->value,
            PermissionEnum::DONATIONS_CREATE->value,
            PermissionEnum::DONATIONS_VERIFY->value,
            PermissionEnum::DONATIONS_REJECT->value,
            PermissionEnum::BENEFICIARIES_VIEW->value,
            PermissionEnum::BENEFICIARIES_CREATE->value,
            PermissionEnum::BENEFICIARIES_UPDATE->value,
            PermissionEnum::BENEFICIARIES_VERIFY->value,
            PermissionEnum::BENEFICIARIES_APPROVE->value,
            PermissionEnum::BENEFICIARIES_DELETE->value,
            PermissionEnum::APPLICATIONS_VIEW->value,
            PermissionEnum::APPLICATIONS_CREATE->value,
            PermissionEnum::APPLICATIONS_REVIEW->value,
            PermissionEnum::SURVEYS_CONDUCT->value,
            PermissionEnum::ASSESSMENTS_EVALUATE->value,
            PermissionEnum::DISTRIBUTIONS_VIEW->value,
            PermissionEnum::DISTRIBUTIONS_CREATE->value,
            PermissionEnum::DISTRIBUTIONS_CONFIRM->value,
            PermissionEnum::DISTRIBUTIONS_PROOF_UPLOAD->value,
            PermissionEnum::FINANCE_VIEW->value,
            PermissionEnum::FINANCE_CREATE->value,
            PermissionEnum::FINANCE_APPROVE->value,
            PermissionEnum::REPORTS_VIEW->value,
            PermissionEnum::REPORTS_EXPORT->value,
            PermissionEnum::AUDIT_VIEW->value,
        ]);

        // Role 3: Petugas Sosial (Surveyor lapangan dan eksekutor penyaluran bantuan)
        $petugasSosial = Role::firstOrCreate(['name' => RoleEnum::PETUGAS_SOSIAL->value, 'guard_name' => 'web']);
        $petugasSosial->syncPermissions([
            PermissionEnum::PROGRAMS_VIEW->value,
            PermissionEnum::DONATIONS_VIEW->value,
            PermissionEnum::BENEFICIARIES_VIEW->value,
            PermissionEnum::BENEFICIARIES_CREATE->value,
            PermissionEnum::BENEFICIARIES_UPDATE->value,
            PermissionEnum::BENEFICIARIES_VERIFY->value,
            PermissionEnum::APPLICATIONS_VIEW->value,
            PermissionEnum::APPLICATIONS_CREATE->value,
            PermissionEnum::APPLICATIONS_REVIEW->value,
            PermissionEnum::SURVEYS_CONDUCT->value,
            PermissionEnum::ASSESSMENTS_EVALUATE->value,
            PermissionEnum::DISTRIBUTIONS_VIEW->value,
            PermissionEnum::DISTRIBUTIONS_CREATE->value,
            PermissionEnum::DISTRIBUTIONS_CONFIRM->value,
            PermissionEnum::DISTRIBUTIONS_PROOF_UPLOAD->value,
        ]);

        // Role 4: Donatur (Pemberi donasi uang / barang publik)
        $donatur = Role::firstOrCreate(['name' => RoleEnum::DONATUR->value, 'guard_name' => 'web']);
        $donatur->syncPermissions([
            PermissionEnum::PROGRAMS_VIEW->value,
            PermissionEnum::DONATIONS_CREATE->value,
            PermissionEnum::DONATIONS_VIEW_OWN->value,
            PermissionEnum::DONATIONS_RECEIPT_DOWNLOAD->value,
        ]);

        // Role 5: Penerima Bantuan (Masyarakat pemohon dan penerima bansos)
        $penerimaBantuan = Role::firstOrCreate(['name' => RoleEnum::PENERIMA_BANTUAN->value, 'guard_name' => 'web']);
        $penerimaBantuan->syncPermissions([
            PermissionEnum::PROGRAMS_VIEW->value,
            PermissionEnum::APPLICATIONS_APPLY->value,
            PermissionEnum::APPLICATIONS_VIEW_OWN->value,
            PermissionEnum::DOCUMENTS_UPLOAD->value,
        ]);

        // Role 6: Finance / Bendahara (Mengelola pencatatan kas, verifikasi donasi, pengeluaran & rekonsiliasi)
        $finance = Role::firstOrCreate(['name' => RoleEnum::FINANCE->value, 'guard_name' => 'web']);
        $finance->syncPermissions([
            PermissionEnum::PROGRAMS_VIEW->value,
            PermissionEnum::DONORS_VIEW->value,
            PermissionEnum::DONATIONS_VIEW->value,
            PermissionEnum::DONATIONS_VERIFY->value,
            PermissionEnum::FINANCE_VIEW->value,
            PermissionEnum::FINANCE_CREATE->value,
            PermissionEnum::FINANCE_APPROVE->value,
            PermissionEnum::REPORTS_VIEW->value,
            PermissionEnum::REPORTS_EXPORT->value,
        ]);

        // Role 7: Verifikator Donasi (Pemeriksaan pembayaran & bukti transfer donasi)
        $verifikatorDonasi = Role::firstOrCreate(['name' => RoleEnum::VERIFIKATOR_DONASI->value, 'guard_name' => 'web']);
        $verifikatorDonasi->syncPermissions([
            PermissionEnum::PROGRAMS_VIEW->value,
            PermissionEnum::DONORS_VIEW->value,
            PermissionEnum::DONATIONS_VIEW->value,
            PermissionEnum::DONATIONS_VERIFY->value,
            PermissionEnum::DONATIONS_REJECT->value,
        ]);

        // Role 8: Manajer Program (Pengawasan program, target, dan capaian penggalangan)
        $manajerProgram = Role::firstOrCreate(['name' => RoleEnum::MANAJER_PROGRAM->value, 'guard_name' => 'web']);
        $manajerProgram->syncPermissions([
            PermissionEnum::PROGRAMS_VIEW->value,
            PermissionEnum::PROGRAMS_CREATE->value,
            PermissionEnum::PROGRAMS_UPDATE->value,
            PermissionEnum::PROGRAMS_PUBLISH->value,
            PermissionEnum::DONORS_VIEW->value,
            PermissionEnum::DONATIONS_VIEW->value,
            PermissionEnum::REPORTS_VIEW->value,
        ]);

        // Role 9: Auditor (Pemeriksaan kepatuhan laporan keuangan dan jejak audit - STRICTLY READ-ONLY)
        $auditor = Role::firstOrCreate(['name' => RoleEnum::AUDITOR->value, 'guard_name' => 'web']);
        $auditor->syncPermissions([
            PermissionEnum::ORGANIZATIONS_VIEW->value,
            PermissionEnum::PROGRAMS_VIEW->value,
            PermissionEnum::DONORS_VIEW->value,
            PermissionEnum::DONATIONS_VIEW->value,
            PermissionEnum::BENEFICIARIES_VIEW->value,
            PermissionEnum::APPLICATIONS_VIEW->value,
            PermissionEnum::DISTRIBUTIONS_VIEW->value,
            PermissionEnum::FINANCE_VIEW->value,
            PermissionEnum::REPORTS_VIEW->value,
            PermissionEnum::REPORTS_EXPORT->value,
            PermissionEnum::AUDIT_VIEW->value,
        ]);

        // Role 10: Relawan (Membantu verifikasi fisik lapangan dan distribusi bansos)
        $relawan = Role::firstOrCreate(['name' => RoleEnum::RELAWAN->value, 'guard_name' => 'web']);
        $relawan->syncPermissions([
            PermissionEnum::PROGRAMS_VIEW->value,
            PermissionEnum::DISTRIBUTIONS_VIEW->value,
            PermissionEnum::DISTRIBUTIONS_CONFIRM->value,
            PermissionEnum::DISTRIBUTIONS_PROOF_UPLOAD->value,
        ]);
    }
}
