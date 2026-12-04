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
use App\Models\Organization;
use App\Models\User;
use App\Notifications\AssistanceApplicationStatusNotification;
use App\Notifications\AssistanceDistributedNotification;
use App\Notifications\DonationCreatedNotification;
use App\Notifications\DonationVerifiedNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationQueueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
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
     * Helper membuat Penerima Bantuan dengan token.
     */
    protected function createPenerimaBantuan(Organization $org): array
    {
        $user = User::factory()->create(['organization_id' => $org->id]);
        $user->assignRole(RoleEnum::PENERIMA_BANTUAN->value);
        $token = $user->createToken('beneficiary_token')->plainTextToken;

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'user_id' => $user->id,
            'full_name' => 'Bapak Sudirman',
            'status' => 'verified',
        ]);

        return [$user, $beneficiary, $token];
    }

    /**
     * 1. Inisiasi donasi uang mengirim notifikasi email instruksi pembayaran (DonationCreatedNotification).
     */
    public function test_donation_creation_dispatches_notification_to_donor(): void
    {
        Notification::fake();

        $org = Organization::factory()->create();
        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'status' => 'active',
            'is_published' => true,
        ]);

        $payload = [
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'nominal_amount' => 500000,
            'donor_name' => 'Ahmad Fauzi',
            'donor_email' => 'ahmad.fauzi@example.com',
            'donor_phone' => '081234567890',
            'payment_method' => 'manual_bank_transfer',
        ];

        $response = $this->postJson('/api/v1/donations/money', $payload);
        $response->assertStatus(201);

        Notification::assertSentTo(
            new \Illuminate\Notifications\AnonymousNotifiable,
            DonationCreatedNotification::class,
            function ($notification, $channels, $notifiable) {
                return $notifiable->routes['mail'] === 'ahmad.fauzi@example.com';
            }
        );
    }

    /**
     * 2. Verifikasi donasi oleh admin memicu notifikasi kuitansi pembayaran (DonationVerifiedNotification).
     */
    public function test_donation_verification_dispatches_notification_to_donor(): void
    {
        Notification::fake();

        $org = Organization::factory()->create();
        [$admin, $tokenAdmin] = $this->createAdminOrg($org);

        $program = DonationProgram::factory()->create(['organization_id' => $org->id]);

        $donorUser = User::factory()->create(['email' => 'donatur.setia@example.com']);
        $donorUser->assignRole(RoleEnum::DONATUR->value);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'user_id' => $donorUser->id,
            'donor_email' => $donorUser->email,
            'donor_name' => $donorUser->name,
            'type' => 'money',
            'status' => 'pending',
        ]);

        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'nominal_amount' => 750000.00,
            'payment_status' => 'pending',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->postJson("/api/v1/admin/donations/money/{$donation->id}/verify");

        $response->assertStatus(200);

        Notification::assertSentTo($donorUser, DonationVerifiedNotification::class);
    }

    /**
     * 3. Review status permohonan bansos mengirim notifikasi ke akun penerima manfaat (AssistanceApplicationStatusNotification).
     */
    public function test_assistance_application_review_dispatches_notification_to_beneficiary(): void
    {
        Notification::fake();

        $org = Organization::factory()->create();
        [$admin, $tokenAdmin] = $this->createAdminOrg($org);
        [$benUser, $beneficiary] = $this->createPenerimaBantuan($org);

        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'status' => 'submitted',
            'requested_amount' => 1500000.00,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->postJson("/api/v1/admin/assistance-applications/{$application->id}/review", [
                'status' => 'approved',
                'approved_amount' => 1500000.00,
                'officer_notes' => 'Disetujui untuk bantuan tahap tanggap darurat.',
            ]);

        $response->assertStatus(200);

        Notification::assertSentTo(
            $benUser,
            AssistanceApplicationStatusNotification::class,
            function ($notification) {
                return $notification->newStatus === 'approved';
            }
        );
    }

    /**
     * 4. Penyelesaian penyaluran bansos mengirim notifikasi konfirmasi (AssistanceDistributedNotification).
     */
    public function test_assistance_distribution_completion_dispatches_notification(): void
    {
        Notification::fake();

        $org = Organization::factory()->create();
        [$admin, $tokenAdmin] = $this->createAdminOrg($org);
        [$benUser, $beneficiary] = $this->createPenerimaBantuan($org);

        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'status' => 'distributed',
        ]);

        $distribution = AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $application->id,
            'status' => 'in_transit',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->postJson("/api/v1/admin/assistance-distributions/{$distribution->id}/status", [
                'status' => 'completed',
                'notes' => 'Telah diserahkan langsung kepada kepala keluarga.',
            ]);

        $response->assertStatus(200);

        Notification::assertSentTo($benUser, AssistanceDistributedNotification::class);
    }

    /**
     * 5. Seluruh kelas notifikasi menghasilkan konten pesan email MailMessage yang valid dan informatif.
     */
    public function test_notifications_render_valid_mail_messages(): void
    {
        $org = Organization::factory()->create(['name' => 'Yayasan Peduli Insan']);
        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'title' => 'Beasiswa Yatim Piatu',
        ]);
        $user = User::factory()->create(['name' => 'Bambang Sudibyo']);

        // 1. DonationCreatedNotification
        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'donation_code' => 'DON-TEST-001',
            'donor_name' => 'Bambang Sudibyo',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'total_amount' => 500123.00,
            'unique_code' => 123,
        ]);
        $mail1 = (new DonationCreatedNotification($donation))->toMail($user);
        $this->assertStringContainsString('DON-TEST-001', $mail1->subject);
        $this->assertStringContainsString('500.123', implode(' ', $mail1->introLines));

        // 2. DonationVerifiedNotification
        $donation->verified_at = now();
        $mail2 = (new DonationVerifiedNotification($donation))->toMail($user);
        $this->assertStringContainsString('Terverifikasi', $mail2->subject);
        $this->assertStringContainsString('DON-TEST-001', implode(' ', $mail2->introLines));

        // 3. AssistanceApplicationStatusNotification
        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Ibu Maryam',
        ]);
        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'application_code' => 'APP-TEST-001',
            'approved_amount' => 2000000.00,
        ]);
        $mail3 = (new AssistanceApplicationStatusNotification($app, 'submitted', 'approved', 'Disetujui pleno'))->toMail($user);
        $this->assertStringContainsString('APP-TEST-001', $mail3->subject);
        $this->assertStringContainsString('DISETUJUI', implode(' ', $mail3->introLines));

        // 4. AssistanceDistributedNotification
        $dist = AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $app->id,
            'distribution_code' => 'DIST-TEST-001',
            'channel' => 'direct_goods',
        ]);
        $mail4 = (new AssistanceDistributedNotification($dist))->toMail($user);
        $this->assertStringContainsString('DIST-TEST-001', $mail4->subject);
    }

    /**
     * 6. Pengguna dapat melihat daftar notifikasi in-app dan menandai sebagai sudah dibaca (read).
     */
    public function test_authenticated_user_can_view_notifications_and_mark_as_read(): void
    {
        $org = Organization::factory()->create();
        [$user, , $token] = $this->createPenerimaBantuan($org);

        $program = DonationProgram::factory()->create(['organization_id' => $org->id]);
        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'user_id' => $user->id,
        ]);
        DonationPayment::factory()->create(['donation_id' => $donation->id]);

        // Kirim notifikasi nyata ke database user
        $user->notify(new DonationCreatedNotification($donation));

        // 1. Cek daftar notifikasi
        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/notifications');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('unread_count', 1)
            ->assertJsonCount(1, 'data');

        $notificationId = $response->json('data.0.id');

        // 2. Tandai sudah dibaca
        $responseRead = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/notifications/{$notificationId}/read");

        $responseRead->assertStatus(200)
            ->assertJsonPath('success', true);

        // 3. Verifikasi unread_count menjadi 0
        $responseAfter = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/notifications');

        $responseAfter->assertStatus(200)
            ->assertJsonPath('unread_count', 0);
    }

    /**
     * 7. Pengguna dapat menandai seluruh notifikasi sekaligus sebagai sudah dibaca (mark-all-read).
     */
    public function test_authenticated_user_can_mark_all_notifications_as_read(): void
    {
        $org = Organization::factory()->create();
        [$user, , $token] = $this->createPenerimaBantuan($org);

        $donation = Donation::factory()->create(['organization_id' => $org->id, 'user_id' => $user->id]);
        DonationPayment::factory()->create(['donation_id' => $donation->id]);

        $user->notify(new DonationCreatedNotification($donation));
        $user->notify(new DonationVerifiedNotification($donation));

        $this->assertEquals(2, $user->unreadNotifications()->count());

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/notifications/read-all');

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertEquals(0, $user->fresh()->unreadNotifications()->count());
    }

    /**
     * 8. Pengguna tanpa token ditolak mengakses endpoint notifikasi (401).
     */
    public function test_unauthenticated_user_cannot_access_notifications(): void
    {
        $response = $this->getJson('/api/v1/notifications');
        $response->assertStatus(401);
    }
}
