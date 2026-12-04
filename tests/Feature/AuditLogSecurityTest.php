<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\ActivityLog;
use App\Models\AssistanceApplication;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuditLogSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        RateLimiter::clear('auth-limiter');
    }

    /**
     * Helper membuat Admin Organisasi dengan token.
     */
    protected function createAdminOrg(Organization $org): array
    {
        $user = User::factory()->create(['organization_id' => $org->id]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);
        $token = $user->createToken('admin_org_token')->plainTextToken;

        return [$user, $token];
    }

    /**
     * 1. Aksi Login dan Logout pengguna secara otomatis terekam dalam ActivityLog (Audit Trail).
     */
    public function test_login_and_logout_creates_audit_log(): void
    {
        $org = Organization::factory()->create();
        $password = 'Secret123!';
        $user = User::factory()->create([
            'organization_id' => $org->id,
            'password' => bcrypt($password),
        ]);
        $user->assignRole(RoleEnum::DONATUR->value);

        // 1. Eksekusi Login
        $responseLogin = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => $password,
        ]);
        $responseLogin->assertStatus(200);
        $token = $responseLogin->json('data.token');

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'organization_id' => $org->id,
            'action' => 'login',
        ]);

        // 2. Eksekusi Logout
        $responseLogout = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/logout');
        $responseLogout->assertStatus(200);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'organization_id' => $org->id,
            'action' => 'logout',
        ]);
    }

    /**
     * 2. Verifikasi dan penolakan transaksi donasi uang terekam dalam audit trail.
     */
    public function test_donation_verification_and_rejection_creates_audit_log(): void
    {
        $org = Organization::factory()->create();
        [$admin, $tokenAdmin] = $this->createAdminOrg($org);

        $program = DonationProgram::factory()->create(['organization_id' => $org->id]);

        // Donasi 1 untuk diverifikasi
        $don1 = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'status' => 'pending',
            'type' => 'money',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $don1->id,
            'nominal_amount' => 500000.00,
            'payment_status' => 'pending',
        ]);

        $resVerify = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->postJson("/api/v1/admin/donations/money/{$don1->id}/verify");
        $resVerify->assertStatus(200);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'organization_id' => $org->id,
            'action' => 'verify',
            'subject_id' => $don1->id,
        ]);

        // Donasi 2 untuk ditolak
        $don2 = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'status' => 'pending',
            'type' => 'money',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $don2->id,
            'payment_status' => 'pending',
        ]);

        $resReject = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->postJson("/api/v1/admin/donations/money/{$don2->id}/reject", [
                'reason' => 'Bukti mutasi rekening tidak valid.',
            ]);
        $resReject->assertStatus(200);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'organization_id' => $org->id,
            'action' => 'reject',
            'subject_id' => $don2->id,
        ]);
    }

    /**
     * 3. Penelaahan status permohonan bansos terekam dalam audit trail.
     */
    public function test_assistance_application_review_creates_audit_log(): void
    {
        $org = Organization::factory()->create();
        [$admin, $tokenAdmin] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);

        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'status' => 'submitted',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->postJson("/api/v1/admin/assistance-applications/{$application->id}/review", [
                'status' => 'approved',
                'approved_amount' => 1000000.00,
                'officer_notes' => 'Disetujui berdasarkan data keluarga.',
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'organization_id' => $org->id,
            'action' => 'review',
            'subject_id' => $application->id,
        ]);
    }

    /**
     * 4. Admin Organisasi dapat melihat daftar riwayat audit log dan memfilternya.
     */
    public function test_admin_organisasi_can_list_and_filter_audit_logs(): void
    {
        $org = Organization::factory()->create();
        [$admin, $tokenAdmin] = $this->createAdminOrg($org);

        ActivityLog::factory()->create([
            'organization_id' => $org->id,
            'action' => 'login',
        ]);

        ActivityLog::factory()->create([
            'organization_id' => $org->id,
            'action' => 'verify',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->getJson('/api/v1/admin/audit-logs?action=login');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.action', 'login');
    }

    /**
     * 5. Admin Organisasi dapat melihat detail satu catatan audit log.
     */
    public function test_admin_can_view_audit_log_detail(): void
    {
        $org = Organization::factory()->create();
        [$admin, $tokenAdmin] = $this->createAdminOrg($org);

        $log = ActivityLog::factory()->create([
            'organization_id' => $org->id,
            'user_id' => $admin->id,
            'action' => 'login',
            'description' => 'Login admin yayasan peduli.',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->getJson("/api/v1/admin/audit-logs/{$log->id}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.description', 'Login admin yayasan peduli.');
    }

    /**
     * 6. Anti-IDOR: Admin Organisasi dilarang mengakses catatan audit log milik yayasan lain.
     */
    public function test_anti_idor_cannot_access_other_organization_audit_log(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        [$adminA, $tokenA] = $this->createAdminOrg($orgA);

        $logB = ActivityLog::factory()->create([
            'organization_id' => $orgB->id,
            'action' => 'verify',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenA}")
            ->getJson("/api/v1/admin/audit-logs/{$logB->id}");

        $response->assertStatus(404);
    }

    /**
     * 7. Respons API dilindungi oleh HTTP Security Headers (X-Frame-Options, X-Content-Type-Options, dll).
     */
    public function test_security_headers_are_present_in_api_responses(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertStatus(200);
        $this->assertEquals('SAMEORIGIN', $response->headers->get('X-Frame-Options'));
        $this->assertEquals('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertEquals('1; mode=block', $response->headers->get('X-XSS-Protection'));
        $this->assertEquals('strict-origin-when-cross-origin', $response->headers->get('Referrer-Policy'));
    }

    /**
     * 8. Rate Limiting memblokir permintaan berlebih (HTTP 429 Too Many Requests) saat melebihi batas.
     */
    public function test_rate_limiter_throttles_excessive_login_attempts(): void
    {
        // auth-limiter diset 5 requests per minute
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'unknown@example.com',
                'password' => 'wrongpass',
            ]);
        }

        // Permintaan ke-6 harus ditolak oleh Rate Limiter (429)
        $responseThrottle = $this->postJson('/api/v1/auth/login', [
            'email' => 'unknown@example.com',
            'password' => 'wrongpass',
        ]);

        $responseThrottle->assertStatus(429)
            ->assertJsonPath('success', false);
    }

    /**
     * 9. Pengguna unauthenticated ditolak mengakses audit log (401).
     */
    public function test_unauthenticated_user_cannot_access_audit_logs(): void
    {
        $response = $this->getJson('/api/v1/admin/audit-logs');
        $response->assertStatus(401);
    }

    /**
     * 10. Audit Log bersifat APPEND-ONLY: Upaya update atau delete dicegah di level model.
     */
    public function test_activity_log_is_strictly_append_only(): void
    {
        $org = Organization::factory()->create();
        $log = ActivityLog::factory()->create([
            'organization_id' => $org->id,
            'action' => 'login',
            'description' => 'Login awal',
        ]);

        $this->expectException(\App\Exceptions\BusinessException::class);
        $log->update(['description' => 'Mencoba manipulasi catatan audit log']);
    }

    /**
     * 11. Sensitive Data Masking: NIK dan nomor telepon dimasking untuk pengguna tanpa otorisasi.
     */
    public function test_sensitive_data_masking_for_unauthorized_parties(): void
    {
        $org = Organization::factory()->create();
        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'nik' => '3201123456789001',
            'family_card_number' => '3201123456789002',
            'phone_number' => '081234567890',
        ]);

        $resource = (new \App\Http\Resources\BeneficiaryResource($beneficiary))->toArray(request());

        $this->assertEquals('320112******9001', $resource['nik']);
        $this->assertEquals('320112******9002', $resource['family_card_number']);
        $this->assertEquals('0812****890', $resource['phone_number']);
    }
}
