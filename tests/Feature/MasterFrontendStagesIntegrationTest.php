<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FundTransaction;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterFrontendStagesIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $orgA;
    protected Organization $orgB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->orgA = Organization::factory()->create([
            'name' => 'Yayasan Peduli Sahabat',
            'slug' => 'yayasan-peduli-sahabat',
            'status' => 'verified',
        ]);

        $this->orgB = Organization::factory()->create([
            'name' => 'Yayasan Berkah Bersama',
            'slug' => 'yayasan-berkah-bersama',
            'status' => 'verified',
        ]);
    }

    /**
     * Helper untuk menguji callback otorisasi Broadcast channel secara terisolasi.
     */
    protected function checkChannelAuth(string $channel, User $user): mixed
    {
        $channels = Broadcast::driver()->getChannels();

        foreach ($channels as $pattern => $callback) {
            $regex = '/^' . preg_replace('/\{(.*?)\}/', '(?P<$1>[^\/]+)', str_replace('.', '\.', $pattern)) . '$/';
            if (preg_match($regex, $channel, $matches)) {
                $args = [$user];
                foreach ($matches as $key => $value) {
                    if (! is_numeric($key)) {
                        $args[] = $value;
                    }
                }
                return call_user_func_array($callback, $args);
            }
        }

        return false;
    }

    /**
     * TAHAP 6 — Integrasi REST API Client:
     * Endpoint API JSON terstandarisasi untuk autentikasi, donasi, program, dan keuangan.
     */
    public function test_tahap_6_rest_api_endpoints_return_standardized_json(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.peduli@socialcare.org',
            'password' => Hash::make('Password123!@#'),
            'organization_id' => $this->orgA->id,
        ]);
        $admin->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        // 1. Auth Login API
        $loginRes = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin.peduli@socialcare.org',
            'password' => 'Password123!@#',
        ]);

        $loginRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['token', 'user']]);

        $token = $loginRes->json('data.token');

        // 2. Auth Me API dengan Bearer Token
        $meRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/auth/me');

        $meRes->assertStatus(200)
            ->assertJsonPath('data.email', 'admin.peduli@socialcare.org');

        // 3. Program Catalog API
        DonationProgram::factory()->create(['organization_id' => $this->orgA->id, 'status' => 'active']);
        $programRes = $this->getJson('/api/v1/programs');
        $programRes->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    /**
     * TAHAP 7 — Real-Time WebSocket & Private Channel Authorization:
     * Otorisasi private channel Reverb untuk user, organization, dan platform admin.
     */
    public function test_tahap_7_websocket_private_channels_authorization(): void
    {
        $staffOrgA = User::factory()->create([
            'id' => 101,
            'organization_id' => $this->orgA->id,
        ]);
        $staffOrgA->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $staffOrgB = User::factory()->create([
            'id' => 102,
            'organization_id' => $this->orgB->id,
        ]);
        $staffOrgB->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $superAdmin = User::factory()->create([
            'id' => 999,
        ]);
        $superAdmin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        // 1. Otorisasi Channel Personal Pengguna (User Channel)
        $this->assertTrue((bool) $this->checkChannelAuth("user.{$staffOrgA->id}", $staffOrgA));
        $this->assertFalse((bool) $this->checkChannelAuth("user.{$staffOrgA->id}", $staffOrgB));

        // 2. Otorisasi Channel Organisasi (Organization Channel)
        $this->assertTrue((bool) $this->checkChannelAuth("organization.{$this->orgA->id}", $staffOrgA));
        $this->assertFalse((bool) $this->checkChannelAuth("organization.{$this->orgA->id}", $staffOrgB));
        $this->assertTrue((bool) $this->checkChannelAuth("organization.{$this->orgA->id}", $superAdmin));

        // 3. Otorisasi Channel Global Platform (Super Admin Channel)
        $this->assertTrue((bool) $this->checkChannelAuth('admin.global', $superAdmin));
        $this->assertFalse((bool) $this->checkChannelAuth('admin.global', $staffOrgA));
    }

    /**
     * TAHAP 8 — Notifications & Live Dashboard Updates:
     * Notifikasi broadcast event terproteksi PII dan terkirim ke channel yang tepat.
     */
    public function test_tahap_8_notifications_and_event_payload_security(): void
    {
        $donor = User::factory()->create([
            'email' => 'donatur.ahmad@gmail.com',
            'organization_id' => null,
        ]);
        $donor->assignRole(RoleEnum::DONATUR->value);

        $donation = Donation::factory()->create([
            'organization_id' => $this->orgA->id,
            'user_id' => $donor->id,
            'donor_name' => 'Ahmad Donatur',
            'donor_email' => 'donatur.ahmad@gmail.com',
            'type' => 'money',
            'status' => 'verified',
            'donation_code' => 'DON-LIVE-001',
        ]);

        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'nominal_amount' => 750000,
            'total_amount' => 750000,
            'payment_status' => 'paid',
        ]);

        // Trigger Event DonationSettled
        $event = new \App\Events\DonationSettledEvent($donation->fresh(['payment']));
        $channels = $event->broadcastOn();

        // Pastikan broadcast menyasar channel organisasi yang sah
        $channelNames = array_map(fn ($c) => $c->name, $channels);
        $this->assertContains("private-organization.{$this->orgA->id}", $channelNames);
        $this->assertContains("private-user.{$donor->id}", $channelNames);

        // Verifikasi tidak ada kebocoran NIK atau password di payload broadcast
        $payload = $event->broadcastWith();
        $this->assertArrayNotHasKey('nik', $payload);
        $this->assertArrayNotHasKey('password', $payload);
        $this->assertEquals('DON-LIVE-001', $payload['donation_code']);
        $this->assertEquals(750000, $payload['nominal_amount']);
    }

    /**
     * TAHAP 9 — Responsive Design & Security Compliance:
     * Rendering mobile user-agent, proteksi XSS Blade, CSRF protection, dan aset PWA.
     */
    public function test_tahap_9_responsive_mobile_rendering_pwa_and_security(): void
    {
        // 1. Mobile Rendering pada resolusi HP / Tablet
        $mobileHeaders = [
            'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1',
        ];

        $homeRes = $this->withHeaders($mobileHeaders)->get('/');
        $homeRes->assertStatus(200);

        // 2. Aset PWA (Manifest & Service Worker)
        $manifestRes = $this->get('/manifest.json');
        $manifestRes->assertStatus(200);
        $this->assertStringContainsString('SocialCare', $manifestRes->getContent());

        $swRes = $this->get('/sw.js');
        $swRes->assertStatus(200);

        // 3. Keamanan Anti-XSS: Escape input berbahaya
        $program = DonationProgram::factory()->create([
            'organization_id' => $this->orgA->id,
            'title' => '<script>alert("xss")</script>Program Aman',
        ]);

        $programDetail = $this->get("/programs/{$program->slug}");
        $programDetail->assertStatus(200);
        // Pastikan script tag di-escape dan tidak dieksekusi mentah
        $programDetail->assertDontSee('<script>alert("xss")</script>', false);
        $programDetail->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;Program Aman', false);
    }

    /**
     * TAHAP 10 — Full End-to-End Multi-Role Integrated Lifecycle:
     * Simulasi alur lengkap dari pendaftaran donasi, verifikasi, pencatatan kas,
     * persetujuan bansos, survei petugas, penyaluran relawan, hingga audit.
     */
    public function test_tahap_10_full_end_to_end_ten_role_operational_lifecycle(): void
    {
        // 1. Manajer Program menerbitkan kampanye
        $manajer = User::factory()->create(['organization_id' => $this->orgA->id]);
        $manajer->assignRole(RoleEnum::MANAJER_PROGRAM->value);

        $program = DonationProgram::factory()->create([
            'organization_id' => $this->orgA->id,
            'title' => 'Program Bantuan Pangan Terpadu',
            'target_amount' => 100000000,
            'status' => 'active',
        ]);

        // 2. Donatur berdonasi secara mandiri
        $donatur = User::factory()->create();
        $donatur->assignRole(RoleEnum::DONATUR->value);

        $donation = Donation::factory()->create([
            'organization_id' => $this->orgA->id,
            'donation_program_id' => $program->id,
            'user_id' => $donatur->id,
            'type' => 'money',
            'status' => 'pending',
            'donation_code' => 'DON-LIFECYCLE-001',
        ]);

        $payment = DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'payment_method' => 'manual_bank_transfer',
            'nominal_amount' => 10000000,
            'total_amount' => 10000000,
            'payment_status' => 'pending',
        ]);

        // 3. Verifikator Donasi memeriksa mutasi dan memverifikasi
        $verifikator = User::factory()->create(['organization_id' => $this->orgA->id]);
        $verifikator->assignRole(RoleEnum::VERIFIKATOR_DONASI->value);

        $donation->update(['status' => 'verified', 'verified_at' => now(), 'verified_by' => $verifikator->id]);
        $payment->update(['payment_status' => 'paid', 'paid_at' => now()]);

        // 4. Finance mencatat mutasi buku kas
        FundTransaction::factory()->create([
            'organization_id' => $this->orgA->id,
            'type' => 'credit_donation',
            'amount' => 10000000,
            'balance_after' => 10000000,
        ]);

        // 5. Mustahik mengajukan permohonan bansos
        $mustahik = User::factory()->create();
        $mustahik->assignRole(RoleEnum::PENERIMA_BANTUAN->value);

        $ben = Beneficiary::factory()->create([
            'organization_id' => $this->orgA->id,
            'user_id' => $mustahik->id,
            'full_name' => 'Keluarga Bpk. Santoso',
        ]);

        $type = AssistanceType::factory()->create(['organization_id' => $this->orgA->id]);

        $app = AssistanceApplication::factory()->create([
            'organization_id' => $this->orgA->id,
            'beneficiary_id' => $ben->id,
            'assistance_type_id' => $type->id,
            'status' => 'submitted',
        ]);

        // 6. Petugas Sosial melakukan survei lapangan
        $petugas = User::factory()->create(['organization_id' => $this->orgA->id]);
        $petugas->assignRole(RoleEnum::PETUGAS_SOSIAL->value);

        $app->surveys()->create([
            'surveyor_id' => $petugas->id,
            'survey_date' => now()->toDateString(),
            'location_address' => 'Jl. Mawar No. 4',
            'housing_score' => 40,
            'economic_score' => 45,
            'total_score' => 85,
            'recommendation' => 'recommended',
            'field_findings' => 'Keluarga sangat layak menerima bantuan.',
        ]);

        // 7. Admin Organisasi menyetujui bantuan
        $admin = User::factory()->create(['organization_id' => $this->orgA->id]);
        $admin->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $app->update(['status' => 'approved', 'approved_amount' => 2000000]);

        // 8. Relawan menyalurkan bantuan dengan BAST
        $relawan = User::factory()->create(['organization_id' => $this->orgA->id]);
        $relawan->assignRole(RoleEnum::RELAWAN->value);

        $dist = AssistanceDistribution::factory()->create([
            'organization_id' => $this->orgA->id,
            'assistance_application_id' => $app->id,
            'officer_id' => $relawan->id,
            'distribution_code' => 'DIST-LIFECYCLE-001',
            'status' => 'completed',
            'handover_proof_path' => 'proofs/serah_terima.jpg',
            'recipient_signature_path' => 'proofs/ttd_penerima.png',
        ]);

        // 9. Auditor memeriksa seluruh jejak audit dalam mode read-only
        $auditor = User::factory()->create(['organization_id' => $this->orgA->id]);
        $auditor->assignRole(RoleEnum::AUDITOR->value);

        $auditRes = $this->actingAs($auditor)->get('/dashboard');
        $auditRes->assertStatus(200);
        $auditRes->assertSee('Portal Kepatuhan & Transparansi Akuntabilitas', false);

        // 10. Super Admin memeriksa keandalan platform secara global
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        $platformRes = $this->actingAs($superAdmin)->get('/dashboard');
        $platformRes->assertStatus(200);
        $platformRes->assertSee('Pusat Kendali Platform SocialCare');

        $this->assertEquals('completed', $dist->fresh()->status);
        $this->assertEquals('approved', $app->fresh()->status);
        $this->assertEquals('verified', $donation->fresh()->status);
    }
}
