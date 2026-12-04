<?php

namespace Database\Seeders;

use App\Enums\RoleEnum;
use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\BeneficiaryAssessment;
use App\Models\BeneficiaryDocument;
use App\Models\BeneficiaryFamily;
use App\Models\BeneficiarySurvey;
use App\Models\Complaint;
use App\Models\DistributionFund;
use App\Models\DistributionItem;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\DonationItem;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FundTransaction;
use App\Models\ItemCategory;
use App\Models\Organization;
use App\Models\PaymentReconciliation;
use App\Models\User;
use App\Models\UserProfile;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    /**
     * Jalankan proses seeding data demo komprehensif.
     */
    public function run(): void
    {
        // 1. Organisasi Multi-Tenant
        $org1 = Organization::firstOrCreate(
            ['slug' => 'yayasan-peduli-kasih-nusantara'],
            [
                'name' => 'Yayasan Peduli Kasih Nusantara',
                'email' => 'kontak@pedulikasih.org',
                'phone' => '021-7890123',
                'address' => 'Jl. Kemang Raya No. 45, Bangka, Mampang Prapatan',
                'city' => 'Jakarta Selatan',
                'province' => 'DKI Jakarta',
                'postal_code' => '12730',
                'legal_number' => 'AHU-0012345.AH.01.04.Tahun 2020',
                'status' => 'active',
                'settings' => [
                    'auto_verify_threshold' => 500000,
                    'receipt_footer' => 'Terima kasih atas kontribusi dan kepedulian Anda.',
                ],
            ]
        );

        $org2 = Organization::firstOrCreate(
            ['slug' => 'lembaga-amanah-sosial-mandiri'],
            [
                'name' => 'Lembaga Amanah Sosial Mandiri',
                'email' => 'info@amanahsosial.org',
                'phone' => '022-6543210',
                'address' => 'Jl. R.E. Martadinata No. 88',
                'city' => 'Bandung',
                'province' => 'Jawa Barat',
                'postal_code' => '40115',
                'legal_number' => 'AHU-0067890.AH.01.04.Tahun 2021',
                'status' => 'active',
            ]
        );

        // 2. Akun Pengguna & Hak Akses Berdasarkan Role
        $defaultPassword = Hash::make('Password123!@#');

        // Admin Organisasi 1
        $adminOrg1 = User::firstOrCreate(
            ['email' => 'admin.peduli@socialcare.org'],
            [
                'organization_id' => $org1->id,
                'name' => 'Rahmat Hidayat (Admin Peduli)',
                'password' => $defaultPassword,
                'email_verified_at' => now(),
            ]
        );
        $adminOrg1->syncRoles([RoleEnum::ADMIN_ORGANISASI->value]);

        // Admin Organisasi 2
        $adminOrg2 = User::firstOrCreate(
            ['email' => 'admin.amanah@socialcare.org'],
            [
                'organization_id' => $org2->id,
                'name' => 'Dewi Lestari (Admin Amanah)',
                'password' => $defaultPassword,
                'email_verified_at' => now(),
            ]
        );
        $adminOrg2->syncRoles([RoleEnum::ADMIN_ORGANISASI->value]);

        // Petugas Sosial 1 & 2
        $petugas1 = User::firstOrCreate(
            ['email' => 'petugas.budi@socialcare.org'],
            [
                'organization_id' => $org1->id,
                'name' => 'Budi Santoso (Petugas Lapangan)',
                'password' => $defaultPassword,
                'email_verified_at' => now(),
            ]
        );
        $petugas1->syncRoles([RoleEnum::PETUGAS_SOSIAL->value]);

        $petugas2 = User::firstOrCreate(
            ['email' => 'petugas.ani@socialcare.org'],
            [
                'organization_id' => $org1->id,
                'name' => 'Ani Wijaya (Petugas Lapangan)',
                'password' => $defaultPassword,
                'email_verified_at' => now(),
            ]
        );
        $petugas2->syncRoles([RoleEnum::PETUGAS_SOSIAL->value]);

        // Donatur 1 & 2
        $donor1 = User::firstOrCreate(
            ['email' => 'donatur.ahmad@gmail.com'],
            [
                'name' => 'Ahmad Fauzi',
                'password' => $defaultPassword,
                'email_verified_at' => now(),
            ]
        );
        $donor1->syncRoles([RoleEnum::DONATUR->value]);

        UserProfile::firstOrCreate(
            ['user_id' => $donor1->id],
            [
                'phone_number' => '081234567890',
                'address' => 'Jl. Tebet Barat Dalam No. 12',
                'city' => 'Jakarta Selatan',
                'province' => 'DKI Jakarta',
                'is_anonymous_default' => false,
            ]
        );

        $donor2 = User::firstOrCreate(
            ['email' => 'donatur.siti@gmail.com'],
            [
                'name' => 'Siti Rahmawati',
                'password' => $defaultPassword,
                'email_verified_at' => now(),
            ]
        );
        $donor2->syncRoles([RoleEnum::DONATUR->value]);

        UserProfile::firstOrCreate(
            ['user_id' => $donor2->id],
            [
                'phone_number' => '081298765432',
                'address' => 'Jl. Fatmawati Raya No. 5',
                'city' => 'Jakarta Selatan',
                'province' => 'DKI Jakarta',
                'is_anonymous_default' => true,
            ]
        );

        // Penerima Bantuan 1 & 2
        $beneficiaryUser1 = User::firstOrCreate(
            ['email' => 'mustahik.joko@gmail.com'],
            [
                'name' => 'Joko Susanto',
                'password' => $defaultPassword,
                'email_verified_at' => now(),
            ]
        );
        $beneficiaryUser1->syncRoles([RoleEnum::PENERIMA_BANTUAN->value]);

        $beneficiaryUser2 = User::firstOrCreate(
            ['email' => 'mustahik.sumarni@gmail.com'],
            [
                'name' => 'Ibu Sumarni',
                'password' => $defaultPassword,
                'email_verified_at' => now(),
            ]
        );
        $beneficiaryUser2->syncRoles([RoleEnum::PENERIMA_BANTUAN->value]);

        // 5 Role Tambahan Komersial & SoD (Organisasi 1)
        // Finance / Bendahara
        $financeUser = User::firstOrCreate(
            ['email' => 'finance.dewi@socialcare.org'],
            [
                'organization_id' => $org1->id,
                'name' => 'Dewi Sartika (Finance & Bendahara)',
                'password' => $defaultPassword,
                'email_verified_at' => now(),
            ]
        );
        $financeUser->syncRoles([RoleEnum::FINANCE->value]);

        // Verifikator Donasi
        $verifikatorUser = User::firstOrCreate(
            ['email' => 'verifikator.eko@socialcare.org'],
            [
                'organization_id' => $org1->id,
                'name' => 'Eko Prasetyo (Verifikator Donasi)',
                'password' => $defaultPassword,
                'email_verified_at' => now(),
            ]
        );
        $verifikatorUser->syncRoles([RoleEnum::VERIFIKATOR_DONASI->value]);

        // Manajer Program
        $manajerUser = User::firstOrCreate(
            ['email' => 'manajer.hendro@socialcare.org'],
            [
                'organization_id' => $org1->id,
                'name' => 'Hendro Wijaya (Manajer Program)',
                'password' => $defaultPassword,
                'email_verified_at' => now(),
            ]
        );
        $manajerUser->syncRoles([RoleEnum::MANAJER_PROGRAM->value]);

        // Auditor
        $auditorUser = User::firstOrCreate(
            ['email' => 'auditor.syam@socialcare.org'],
            [
                'organization_id' => $org1->id,
                'name' => 'Syamsul Bahri (Auditor Independen)',
                'password' => $defaultPassword,
                'email_verified_at' => now(),
            ]
        );
        $auditorUser->syncRoles([RoleEnum::AUDITOR->value]);

        // Relawan
        $relawanUser = User::firstOrCreate(
            ['email' => 'relawan.fajar@socialcare.org'],
            [
                'organization_id' => $org1->id,
                'name' => 'Fajar Ramadhan (Relawan Lapangan)',
                'password' => $defaultPassword,
                'email_verified_at' => now(),
            ]
        );
        $relawanUser->syncRoles([RoleEnum::RELAWAN->value]);

        // 3. Kategori Donasi (Program)
        $catSembako = DonationCategory::firstOrCreate(
            ['organization_id' => $org1->id, 'slug' => 'bantuan-sembako-pangan'],
            [
                'name' => 'Bantuan Sembako & Pangan Pokok',
                'description' => 'Penyaluran sembako dan bahan pangan bagi dhuafa serta keluarga prasejahtera.',
                'icon' => 'food-basket',
                'is_active' => true,
            ]
        );

        $catPendidikan = DonationCategory::firstOrCreate(
            ['organization_id' => $org1->id, 'slug' => 'beasiswa-pendidikan-yatim'],
            [
                'name' => 'Beasiswa Pendidikan Yatim & Dhuafa',
                'description' => 'Bantuan biaya SPP, buku, dan perlengkapan sekolah bagi anak berprestasi.',
                'icon' => 'school',
                'is_active' => true,
            ]
        );

        $catKesehatan = DonationCategory::firstOrCreate(
            ['organization_id' => $org1->id, 'slug' => 'layanan-kesehatan-lansia'],
            [
                'name' => 'Layanan Kesehatan & Lansia',
                'description' => 'Pemeriksaan medis gratis dan subsidi obat untuk keluarga kurang mampu.',
                'icon' => 'medical-bag',
                'is_active' => true,
            ]
        );

        // 4. Kategori Barang (Goods Donation)
        $itemCatPangan = ItemCategory::firstOrCreate(
            ['organization_id' => $org1->id, 'slug' => 'paket-sembako-pokok'],
            [
                'name' => 'Paket Sembako Pokok',
                'description' => 'Beras, minyak goreng, gula, dan mie instan.',
            ]
        );

        $itemCatBuku = ItemCategory::firstOrCreate(
            ['organization_id' => $org1->id, 'slug' => 'buku-dan-alat-tulis'],
            [
                'name' => 'Buku & Perlengkapan Sekolah',
                'description' => 'Buku tulis, seragam, dan tas sekolah.',
            ]
        );

        // 5. Jenis Bantuan Sosial (Assistance Types)
        $typeSembako = AssistanceType::firstOrCreate(
            ['organization_id' => $org1->id, 'slug' => 'paket-sembako-keluarga'],
            [
                'name' => 'Paket Sembako Keluarga',
                'category' => 'goods',
                'standard_amount' => 500000,
                'description' => 'Paket beras 10kg, minyak 2L, sarden, dan gula untuk 1 bulan.',
                'required_documents' => ['KTP', 'KK', 'Surat Keterangan Tidak Mampu'],
                'is_active' => true,
            ]
        );

        $typeMedis = AssistanceType::firstOrCreate(
            ['organization_id' => $org1->id, 'slug' => 'bantuan-biaya-pengobatan'],
            [
                'name' => 'Bantuan Biaya Pengobatan',
                'category' => 'cash',
                'standard_amount' => 1500000,
                'description' => 'Bantuan tunai langsung untuk menebus resep obat kronis.',
                'required_documents' => ['KTP', 'KK', 'Surat Dokter / Resep'],
                'is_active' => true,
            ]
        );

        // 6. Kategori Pengeluaran (Expense Categories)
        $expCatLogistik = ExpenseCategory::firstOrCreate(
            ['organization_id' => $org1->id, 'code' => 'EXP-LOG'],
            [
                'name' => 'Logistik & Pengiriman Sembako',
                'description' => 'Biaya armada pengangkutan dan kurir penyaluran bantuan.',
            ]
        );

        $expCatHonor = ExpenseCategory::firstOrCreate(
            ['organization_id' => $org1->id, 'code' => 'EXP-HON'],
            [
                'name' => 'Honorarium Relawan Lapangan',
                'description' => 'Uang saku dan transportasi bagi petugas survei bansos.',
            ]
        );

        // 7. Program Donasi
        $progRamadhan = DonationProgram::firstOrCreate(
            ['organization_id' => $org1->id, 'slug' => 'paket-sembako-ramadhan-1447h'],
            [
                'donation_category_id' => $catSembako->id,
                'created_by' => $adminOrg1->id,
                'title' => 'Paket Sembako Ramadhan 1447H untuk 500 Dhuafa',
                'summary' => 'Berbagi kebahagiaan pangan menyambut bulan suci Ramadhan bagi kaum dhuafa.',
                'description' => 'Program penggalangan dana sembako yang akan disalurkan secara serentak ke berbagai pelosok.',
                'target_amount' => 100000000,
                'collected_amount' => 25000000,
                'start_date' => Carbon::now()->subDays(10)->toDateString(),
                'end_date' => Carbon::now()->addDays(20)->toDateString(),
                'status' => 'active',
                'is_published' => true,
                'is_urgent' => true,
            ]
        );

        $progBeasiswa = DonationProgram::firstOrCreate(
            ['organization_id' => $org1->id, 'slug' => 'beasiswa-anak-dhuafa-berprestasi-2026'],
            [
                'donation_category_id' => $catPendidikan->id,
                'created_by' => $adminOrg1->id,
                'title' => 'Beasiswa Anak Dhuafa Berprestasi 2026',
                'summary' => 'Bantu anak-anak berprestasi tetap bersekolah tanpa khawatir biaya SPP.',
                'description' => 'Dukungan pendidikan formal untuk tingkat SD hingga SMA dari keluarga prasejahtera.',
                'target_amount' => 50000000,
                'collected_amount' => 15000000,
                'start_date' => Carbon::now()->subDays(5)->toDateString(),
                'end_date' => Carbon::now()->addDays(55)->toDateString(),
                'status' => 'active',
                'is_published' => true,
                'is_urgent' => false,
            ]
        );

        // 8. Transaksi Donasi Uang (Verified) & Ledger Kas
        $donationMoney = Donation::firstOrCreate(
            ['donation_code' => 'DON-202611-0001'],
            [
                'organization_id' => $org1->id,
                'donation_program_id' => $progRamadhan->id,
                'user_id' => $donor1->id,
                'type' => 'money',
                'donor_name' => 'Ahmad Fauzi',
                'donor_email' => 'donatur.ahmad@gmail.com',
                'donor_phone' => '081234567890',
                'is_anonymous' => false,
                'status' => 'verified',
                'donor_notes' => 'Semoga berkah dan meringankan beban penerima.',
                'verified_by' => $adminOrg1->id,
                'verified_at' => Carbon::now()->subDays(2),
            ]
        );

        DonationPayment::firstOrCreate(
            ['donation_id' => $donationMoney->id],
            [
                'payment_method' => 'manual_bank_transfer',
                'nominal_amount' => 5000000,
                'unique_code' => 123,
                'total_amount' => 5000123,
                'payment_status' => 'paid',
                'payment_proof_path' => 'proofs/demo_transfer_proof.jpg',
                'paid_at' => Carbon::now()->subDays(2),
            ]
        );

        // Catat mutasi kas masuk ke buku besar (Credit)
        FundTransaction::firstOrCreate(
            ['transaction_code' => 'TXN-202611-0001'],
            [
                'organization_id' => $org1->id,
                'donation_program_id' => $progRamadhan->id,
                'created_by' => $adminOrg1->id,
                'type' => 'credit_donation',
                'amount' => 5000123,
                'balance_after' => 5000123,
                'reference_type' => 'donation',
                'reference_id' => $donationMoney->id,
                'description' => 'Penerimaan donasi transfer bank dari Ahmad Fauzi',
                'transaction_date' => Carbon::now()->subDays(2),
            ]
        );

        // 9. Transaksi Donasi Barang & Gudang
        $donationGoods = Donation::firstOrCreate(
            ['donation_code' => 'DNB-202611-0001'],
            [
                'organization_id' => $org1->id,
                'donation_program_id' => $progRamadhan->id,
                'user_id' => $donor2->id,
                'type' => 'goods',
                'delivery_method' => 'courier',
                'courier_name' => 'JNE Express',
                'tracking_number' => 'JNE8877665544',
                'donor_name' => 'Siti Rahmawati',
                'donor_email' => 'donatur.siti@gmail.com',
                'donor_phone' => '081298765432',
                'is_anonymous' => true,
                'status' => 'verified',
                'donor_notes' => '50 paket sembako dan beras.',
                'verified_by' => $adminOrg1->id,
                'verified_at' => Carbon::now()->subDays(1),
                'received_at' => Carbon::now()->subDays(1),
            ]
        );

        $goodItem = DonationItem::firstOrCreate(
            ['donation_id' => $donationGoods->id, 'item_name' => 'Beras Pandan Wangi 5kg'],
            [
                'item_category_id' => $itemCatPangan->id,
                'quantity' => 50,
                'unit' => 'karung',
                'estimated_value' => 3750000,
                'condition' => 'new',
                'storage_location' => 'Gudang Utama - Rak A01',
                'status' => 'in_storage',
                'notes' => 'Kondisi kemasan rapi dan kedap udara.',
            ]
        );

        // 10. Data Penerima Bansos (Beneficiary) & Anggota Keluarga
        $beneficiary1 = Beneficiary::firstOrCreate(
            ['nik' => '3201011205800001'],
            [
                'organization_id' => $org1->id,
                'user_id' => $beneficiaryUser1->id,
                'family_card_number' => '3201010101800001',
                'full_name' => 'Joko Susanto',
                'gender' => 'male',
                'birth_date' => '1980-05-12',
                'phone_number' => '085712345678',
                'address' => 'Kp. Babakan RT 03/RW 04',
                'rt_rw' => '03/04',
                'village' => 'Sukajaya',
                'district' => 'Tamansari',
                'city' => 'Bogor',
                'province' => 'Jawa Barat',
                'postal_code' => '16610',
                'occupation' => 'Buruh Harian Lepas',
                'monthly_income' => 1200000,
                'dependents_count' => 3,
                'housing_status' => 'rented',
                'status' => 'verified',
            ]
        );

        BeneficiaryFamily::firstOrCreate(
            ['beneficiary_id' => $beneficiary1->id, 'nik' => '3201014506840001'],
            [
                'full_name' => 'Siti Aisyah',
                'relationship' => 'Istri',
                'gender' => 'female',
                'birth_date' => '1984-06-15',
                'education' => 'SMP',
                'occupation' => 'Ibu Rumah Tangga',
                'is_dependent' => true,
            ]
        );

        BeneficiaryFamily::firstOrCreate(
            ['beneficiary_id' => $beneficiary1->id, 'nik' => '3201011002120001'],
            [
                'full_name' => 'Dimas Nugraha',
                'relationship' => 'Anak',
                'gender' => 'male',
                'birth_date' => '2012-02-10',
                'education' => 'SD',
                'occupation' => 'Pelajar',
                'is_dependent' => true,
            ]
        );

        BeneficiaryDocument::firstOrCreate(
            ['beneficiary_id' => $beneficiary1->id, 'document_type' => 'ktp'],
            [
                'document_number' => '3201011205800001',
                'file_path' => 'documents/demo_ktp_joko.jpg',
                'file_name' => 'ktp_joko.jpg',
                'verification_status' => 'verified',
                'verified_by' => $petugas1->id,
                'verified_at' => Carbon::now()->subDays(3),
            ]
        );

        $beneficiary2 = Beneficiary::firstOrCreate(
            ['nik' => '3201015508850002'],
            [
                'organization_id' => $org1->id,
                'user_id' => $beneficiaryUser2->id,
                'family_card_number' => '3201010101850002',
                'full_name' => 'Ibu Sumarni',
                'gender' => 'female',
                'birth_date' => '1985-08-15',
                'phone_number' => '085712349999',
                'address' => 'Kp. Sukamaju RT 02/RW 01',
                'rt_rw' => '02/01',
                'village' => 'Sukajaya',
                'district' => 'Tamansari',
                'city' => 'Bogor',
                'province' => 'Jawa Barat',
                'postal_code' => '16610',
                'occupation' => 'Pedagang Gorengan',
                'monthly_income' => 950000,
                'dependents_count' => 2,
                'housing_status' => 'rented',
                'status' => 'verified',
            ]
        );

        // 11. Pengajuan Permohonan Bantuan Sosial (Application)
        $app1 = AssistanceApplication::firstOrCreate(
            ['application_code' => 'APP-202611-0001'],
            [
                'organization_id' => $org1->id,
                'beneficiary_id' => $beneficiary1->id,
                'assistance_type_id' => $typeSembako->id,
                'donation_program_id' => $progRamadhan->id,
                'submission_date' => Carbon::now()->subDays(4),
                'requested_amount' => 500000,
                'approved_amount' => 500000,
                'urgency_level' => 'high',
                'reason_of_need' => 'Kepala keluarga sakit selama 2 minggu sehingga tidak ada penghasilan untuk pangan keluarga.',
                'status' => 'approved',
                'reviewed_by' => $adminOrg1->id,
                'reviewed_at' => Carbon::now()->subDays(2),
                'officer_notes' => 'Telah disurvei langsung oleh Petugas Budi dan sangat memenuhi kriteria.',
            ]
        );

        // App 2: Menunggu Survei Lapangan Faktual (Untuk Demo Modal Survei)
        $app2 = AssistanceApplication::firstOrCreate(
            ['application_code' => 'APP-202611-0002'],
            [
                'organization_id' => $org1->id,
                'beneficiary_id' => $beneficiary2->id,
                'assistance_type_id' => $typeSembako->id,
                'donation_program_id' => $progBeasiswa->id,
                'submission_date' => Carbon::now()->subDays(1),
                'requested_amount' => 750000,
                'urgency_level' => 'medium',
                'reason_of_need' => 'Bantuan perlengkapan sekolah dan seragam anak yatim piatu.',
                'status' => 'submitted',
            ]
        );

        // App 3: Sudah Disurvei, Menunggu Penilaian Formal Assessment (Untuk Demo Modal Assessment)
        $app3 = AssistanceApplication::firstOrCreate(
            ['application_code' => 'APP-202611-0003'],
            [
                'organization_id' => $org1->id,
                'beneficiary_id' => $beneficiary1->id,
                'assistance_type_id' => $typeMedis->id,
                'donation_program_id' => $progRamadhan->id,
                'submission_date' => Carbon::now()->subDays(2),
                'requested_amount' => 1200000,
                'urgency_level' => 'high',
                'reason_of_need' => 'Biaya tebus obat dan terapi rawat jalan pasca operasi.',
                'status' => 'in_review',
            ]
        );

        // App 4: Sudah Disetujui (Approved), Siap Dijadwalkan Penyalurannya (Untuk Demo Modal Penyaluran)
        $app4 = AssistanceApplication::firstOrCreate(
            ['application_code' => 'APP-202611-0004'],
            [
                'organization_id' => $org1->id,
                'beneficiary_id' => $beneficiary2->id,
                'assistance_type_id' => $typeSembako->id,
                'donation_program_id' => $progRamadhan->id,
                'submission_date' => Carbon::now()->subDays(3),
                'requested_amount' => 500000,
                'approved_amount' => 500000,
                'urgency_level' => 'high',
                'reason_of_need' => 'Bantuan sembako lansia tunggal sebatang kara.',
                'status' => 'approved',
                'reviewed_by' => $adminOrg1->id,
                'reviewed_at' => Carbon::now()->subDay(),
                'officer_notes' => 'Disetujui untuk paket sembako beras dan minyak goreng.',
            ]
        );

        // 12. Survei Lapangan & Penilaian Kelayakan
        $survey1 = BeneficiarySurvey::firstOrCreate(
            ['assistance_application_id' => $app1->id],
            [
                'surveyor_id' => $petugas1->id,
                'survey_date' => Carbon::now()->subDays(3)->toDateString(),
                'location_address' => 'Kp. Babakan RT 03/RW 04, Desa Sukajaya',
                'housing_score' => 85,
                'economic_score' => 90,
                'total_score' => 87.5,
                'recommendation' => 'highly_recommended',
                'field_findings' => 'Dinding rumah semi-permanen, lantai semen retak, cadangan makanan menipis.',
                'survey_photos' => ['surveys/demo_house_front.jpg', 'surveys/demo_kitchen.jpg'],
            ]
        );

        // Survei untuk App 3 (Siap dinilai oleh Assessor di Modal Asesmen)
        BeneficiarySurvey::firstOrCreate(
            ['assistance_application_id' => $app3->id],
            [
                'surveyor_id' => $petugas1->id,
                'survey_date' => Carbon::now()->subDays(1)->toDateString(),
                'location_address' => 'Kp. Babakan RT 03/RW 04, Desa Sukajaya',
                'housing_score' => 78,
                'economic_score' => 82,
                'total_score' => 80.0,
                'recommendation' => 'recommended',
                'field_findings' => 'Keluarga membutuhkan bantuan medis mendesak, berkas resep dokter dan rujukan rumah sakit lengkap.',
                'survey_photos' => ['surveys/demo_house_front.jpg'],
            ]
        );

        BeneficiaryAssessment::firstOrCreate(
            ['assistance_application_id' => $app1->id],
            [
                'assessor_id' => $adminOrg1->id,
                'final_score' => 87.5,
                'eligibility_decision' => 'eligible',
                'assessment_summary' => 'Hasil survei valid dan sesuai kriteria kemiskinan ekstrem.',
                'assessed_at' => Carbon::now()->subDays(2),
            ]
        );

        // 13. Penyaluran Bantuan Sosial (Distribution)
        $dist1 = AssistanceDistribution::firstOrCreate(
            ['distribution_code' => 'DST-202611-0001'],
            [
                'organization_id' => $org1->id,
                'assistance_application_id' => $app1->id,
                'officer_id' => $petugas1->id,
                'distribution_date' => Carbon::now()->subDay()->toDateString(),
                'channel' => 'direct_goods',
                'status' => 'completed',
                'handover_proof_path' => 'proofs/demo_handover.jpg',
                'recipient_signature_path' => 'signatures/demo_signature.png',
                'notes' => 'Bantuan sembako telah diserahkan langsung kepada Bapak Joko Susanto.',
            ]
        );

        DistributionItem::firstOrCreate(
            ['assistance_distribution_id' => $dist1->id, 'item_name' => 'Beras Pandan Wangi 5kg'],
            [
                'donation_item_id' => $goodItem->id,
                'quantity' => 2,
                'unit' => 'karung',
                'notes' => 'Diambil dari Gudang Utama Rak A01',
            ]
        );

        // Kurangi stok barang donasi yang telah disalurkan
        $goodItem->update([
            'quantity' => 48,
            'status' => 'distributed',
        ]);

        // 14. Pengeluaran Operasional (Expense) & Mutasi Debit Kas
        $expense1 = Expense::firstOrCreate(
            ['expense_code' => 'EXP-202611-0001'],
            [
                'organization_id' => $org1->id,
                'donation_program_id' => $progRamadhan->id,
                'expense_category_id' => $expCatLogistik->id,
                'created_by' => $adminOrg1->id,
                'amount' => 350000,
                'expense_date' => Carbon::now()->subDay()->toDateString(),
                'paid_to' => 'Jasa Angkut Mandiri Jaya',
                'description' => 'Sewa mobil pickup untuk distribusi sembako wilayah Tamansari Bogor',
                'receipt_file_path' => 'receipts/demo_pickup_receipt.jpg',
                'status' => 'approved',
            ]
        );

        FundTransaction::firstOrCreate(
            ['transaction_code' => 'TXN-202611-0002'],
            [
                'organization_id' => $org1->id,
                'donation_program_id' => $progRamadhan->id,
                'created_by' => $adminOrg1->id,
                'type' => 'debit_expense',
                'amount' => 350000,
                'balance_after' => 4650123,
                'reference_type' => 'expense',
                'reference_id' => $expense1->id,
                'description' => 'Pembayaran sewa mobil pickup untuk pengiriman sembako',
                'transaction_date' => Carbon::now()->subDay(),
            ]
        );

        // 12. Layanan Aspirasi & Pengaduan Publik
        Complaint::firstOrCreate(
            ['ticket_code' => 'TKT-202611-00001'],
            [
                'organization_id' => $org1->id,
                'user_id' => $donor1->id,
                'reporter_name' => 'Ahmad Fauzi',
                'reporter_email' => 'donatur.ahmad@gmail.com',
                'reporter_phone' => '081234567890',
                'category' => 'donation_issue',
                'subject' => 'Konfirmasi Status Donasi Paket Sembako Ramadhan',
                'description' => 'Mohon bantuan konfirmasi donasi saya melalui QRIS, saldo rekening sudah terpotong.',
                'priority' => 'medium',
                'status' => 'resolved',
                'handled_by' => $adminOrg1->id,
                'resolution_notes' => 'Pembayaran QRIS telah terverifikasi secara realtime melalui gateway dan kuitansi digital telah diterbitkan.',
                'resolved_at' => Carbon::now()->subHours(6),
            ]
        );

        Complaint::firstOrCreate(
            ['ticket_code' => 'TKT-202611-00002'],
            [
                'organization_id' => $org1->id,
                'reporter_name' => 'Budi Santoso',
                'reporter_email' => 'warga.peduli@gmail.com',
                'reporter_phone' => '085711223344',
                'category' => 'distribution_fraud',
                'subject' => 'Laporan Keterlambatan Paket Bantuan Sembako Warga Lansia',
                'description' => 'Sebagian warga lansia di RT 04 belum menerima paket sembako gelombang pertama, mohon info jadwal penyerahan berikutnya.',
                'priority' => 'high',
                'status' => 'in_investigation',
                'handled_by' => $adminOrg1->id,
                'resolution_notes' => 'Sedang dikoordinasikan dengan relawan lapangan untuk penyerahan langsung ke rumah mustahik.',
            ]
        );

        Complaint::firstOrCreate(
            ['ticket_code' => 'TKT-202611-00003'],
            [
                'organization_id' => $org1->id,
                'reporter_name' => 'Ibu Sumarni',
                'reporter_email' => 'mustahik.sumarni@gmail.com',
                'reporter_phone' => '081399887766',
                'category' => 'service_quality',
                'subject' => 'Jadwal Survei Lapangan Lanjutan',
                'description' => 'Kapan tim relawan atau petugas survei kelayakan berkunjung ke alamat saya?',
                'priority' => 'low',
                'status' => 'submitted',
            ]
        );

        // 13. Rekonsiliasi Keuangan Pembayaran Gateway
        PaymentReconciliation::firstOrCreate(
            ['reconciliation_code' => 'REC-202611-00001'],
            [
                'organization_id' => $org1->id,
                'reconciled_by' => $financeUser->id,
                'period_start' => Carbon::now()->startOfMonth()->toDateString(),
                'period_end' => Carbon::now()->toDateString(),
                'total_gateway_transactions' => 5,
                'total_gateway_amount' => 5000123,
                'total_ledger_amount' => 5000123,
                'total_gateway_fee' => 35000,
                'net_settlement_amount' => 4965123,
                'discrepancy_amount' => 0,
                'status' => 'matched',
                'notes' => 'Rekonsiliasi transaksi pembayaran gateway periode berjalan telah cocok dan terverifikasi akurat tanpa selisih.',
            ]
        );
    }
}
