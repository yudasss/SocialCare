<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Events\AidDistributedEvent;
use App\Events\ApplicationStatusUpdatedEvent;
use App\Events\ComplaintCreatedEvent;
use App\Events\DonationSettledEvent;
use App\Events\LedgerEntryCreatedEvent;
use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\Complaint;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\FundTransaction;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class BroadcastingChannelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Helper untuk memanggil callback otorisasi channel Broadcast secara terisolasi.
     */
    protected function checkChannelAuth(string $channel, User $user, array $params = []): mixed
    {
        // Mendapatkan authorizer channel dari driver broadcast
        $channels = Broadcast::driver()->getChannels();

        foreach ($channels as $pattern => $callback) {
            // Evaluasi pattern channel (cth: user.{id} atau platform)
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
     * 1. Otorisasi Channel User: Pengguna hanya boleh mendengarkan channel miliknya sendiri.
     */
    public function test_user_channel_authorization_isolates_between_users(): void
    {
        $user1 = User::factory()->create(['id' => 101]);
        $user2 = User::factory()->create(['id' => 102]);

        // User 1 berhak mendengarkan channel user.101
        $this->assertTrue((bool) $this->checkChannelAuth('user.101', $user1));
        $this->assertTrue((bool) $this->checkChannelAuth('App.Models.User.101', $user1));

        // User 1 ditolak mendengarkan channel user.102
        $this->assertFalse((bool) $this->checkChannelAuth('user.102', $user1));
        $this->assertFalse((bool) $this->checkChannelAuth('App.Models.User.102', $user1));
    }

    /**
     * 2. Otorisasi Channel Organization: Staf hanya boleh mendengarkan channel organisasinya.
     */
    public function test_organization_channel_authorization_isolates_tenants(): void
    {
        $org1 = Organization::factory()->create(['id' => 201]);
        $org2 = Organization::factory()->create(['id' => 202]);

        $admin1 = User::factory()->create(['organization_id' => $org1->id]);
        $admin1->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $admin2 = User::factory()->create(['organization_id' => $org2->id]);
        $admin2->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        // Admin 1 diizinkan di org 201, tetapi ditolak di org 202
        $this->assertTrue((bool) $this->checkChannelAuth("organization.{$org1->id}", $admin1));
        $this->assertFalse((bool) $this->checkChannelAuth("organization.{$org2->id}", $admin1));

        // Admin 2 diizinkan di org 202, tetapi ditolak di org 201
        $this->assertTrue((bool) $this->checkChannelAuth("organization.{$org2->id}", $admin2));
        $this->assertFalse((bool) $this->checkChannelAuth("organization.{$org1->id}", $admin2));

        // Super Admin memiliki akses global ke seluruh channel organisasi
        $this->assertTrue((bool) $this->checkChannelAuth("organization.{$org1->id}", $superAdmin));
        $this->assertTrue((bool) $this->checkChannelAuth("organization.{$org2->id}", $superAdmin));
    }

    /**
     * 3. Otorisasi Channel Platform: Hanya Super Admin Platform yang boleh mendengarkan.
     */
    public function test_platform_channel_is_restricted_to_super_admin(): void
    {
        $org = Organization::factory()->create();

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        $adminOrg = User::factory()->create(['organization_id' => $org->id]);
        $adminOrg->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $donor = User::factory()->create();
        $donor->assignRole(RoleEnum::DONATUR->value);

        // Super Admin diizinkan
        $this->assertTrue((bool) $this->checkChannelAuth('platform', $superAdmin));

        // Role selain Super Admin ditolak
        $this->assertFalse((bool) $this->checkChannelAuth('platform', $adminOrg));
        $this->assertFalse((bool) $this->checkChannelAuth('platform', $donor));
    }

    /**
     * 4. DonationSettledEvent: Broadcast ke channel publik, user donatur, dan organisasi tanpa membocorkan PII.
     */
    public function test_donation_settled_event_broadcast_and_payload_sanitization(): void
    {
        $org = Organization::factory()->create();
        $program = DonationProgram::factory()->create(['organization_id' => $org->id]);
        $donor = User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi.santoso@example.com']);
        $donor->assignRole(RoleEnum::DONATUR->value);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'user_id' => $donor->id,
            'donation_code' => 'DON-2026-0001',
            'type' => 'money',
            'status' => 'verified',
            'donor_name' => 'Budi Santoso',
            'donor_email' => 'budi.santoso@example.com',
            'donor_phone' => '081234567890',
            'verified_at' => now(),
        ]);

        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'nominal_amount' => 1000000.00,
        ]);

        $event = new DonationSettledEvent($donation->fresh(['payment']));

        $channels = array_map(fn ($c) => (string) $c, $event->broadcastOn());
        $this->assertContains("campaign.{$program->id}", $channels);
        $this->assertContains("private-user.{$donor->id}", $channels);
        $this->assertContains("private-organization.{$org->id}", $channels);

        $payload = $event->broadcastWith();
        $this->assertEquals('DON-2026-0001', $payload['donation_code']);
        $this->assertEquals(1000000.00, $payload['nominal_amount']);
        $this->assertEquals('donation.settled', $payload['event']);

        // Anti Data Leak: Tidak boleh memuat NIK, nomor HP, atau email pribadi donatur
        $this->assertArrayNotHasKey('donor_phone', $payload);
        $this->assertArrayNotHasKey('donor_email', $payload);
        $this->assertArrayNotHasKey('nik', $payload);
    }

    /**
     * 5. ApplicationStatusUpdatedEvent: Broadcast perubahan status bansos tanpa kebocoran PII mustahik.
     */
    public function test_application_status_updated_event_broadcast_and_payload(): void
    {
        $org = Organization::factory()->create();
        $benUser = User::factory()->create(['name' => 'Pak Ahmad']);
        $benUser->assignRole(RoleEnum::PENERIMA_BANTUAN->value);

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'user_id' => $benUser->id,
            'nik' => '3201123456789001',
            'family_card_number' => '3201123456789002',
            'full_name' => 'Pak Ahmad',
        ]);

        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'application_code' => 'APP-2026-999',
            'status' => 'approved',
        ]);

        $event = new ApplicationStatusUpdatedEvent($app->fresh(['beneficiary']), 'surveyed', 'approved', 'Disetujui komite');

        $channels = array_map(fn ($c) => (string) $c, $event->broadcastOn());
        $this->assertContains("private-user.{$benUser->id}", $channels);
        $this->assertContains("private-organization.{$org->id}", $channels);

        $payload = $event->broadcastWith();
        $this->assertEquals('APP-2026-999', $payload['application_code']);
        $this->assertEquals('surveyed', $payload['previous_status']);
        $this->assertEquals('approved', $payload['new_status']);

        // Anti Data Leak: Tidak boleh ada NIK atau No KK
        $this->assertArrayNotHasKey('nik', $payload);
        $this->assertArrayNotHasKey('no_kk', $payload);
        $this->assertArrayNotHasKey('address', $payload);
    }

    /**
     * 6. AidDistributedEvent: Broadcast konfirmasi penyaluran bantuan BAST ke mustahik & organisasi.
     */
    public function test_aid_distributed_event_broadcast_channels_and_payload(): void
    {
        $org = Organization::factory()->create();
        $benUser = User::factory()->create();
        $benUser->assignRole(RoleEnum::PENERIMA_BANTUAN->value);

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'user_id' => $benUser->id,
        ]);

        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
        ]);

        $dist = AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $app->id,
            'distribution_code' => 'DIST-2026-001',
            'channel' => 'direct_goods',
            'status' => 'completed',
        ]);

        $event = new AidDistributedEvent($dist->fresh(['application.beneficiary.user']));

        $channels = array_map(fn ($c) => (string) $c, $event->broadcastOn());
        $this->assertContains("private-user.{$benUser->id}", $channels);
        $this->assertContains("private-organization.{$org->id}", $channels);

        $payload = $event->broadcastWith();
        $this->assertEquals('DIST-2026-001', $payload['distribution_code']);
        $this->assertEquals('completed', $payload['status']);
        $this->assertEquals('aid.distributed', $payload['event']);
    }

    /**
     * 7. ComplaintCreatedEvent: Broadcast aduan ke organisasi dan platform (Super Admin) dengan perlindungan whistleblowing.
     */
    public function test_complaint_created_event_broadcasts_to_org_and_platform(): void
    {
        $org = Organization::factory()->create();
        $reporter = User::factory()->create();

        $complaint = Complaint::create([
            'ticket_code' => 'TKT-202602-ABC12',
            'organization_id' => $org->id,
            'user_id' => $reporter->id,
            'reporter_name' => 'Warga Peduli',
            'reporter_email' => 'warga@example.com',
            'reporter_phone' => '08567890123',
            'category' => 'distribution_fraud',
            'subject' => 'Penyaluran beras belum tiba',
            'description' => 'Mohon konfirmasi jadwal penyaluran di RT 03.',
            'priority' => 'high',
            'status' => 'submitted',
        ]);

        $event = new ComplaintCreatedEvent($complaint);

        $channels = array_map(fn ($c) => (string) $c, $event->broadcastOn());
        $this->assertContains("private-organization.{$org->id}", $channels);
        $this->assertContains('private-platform', $channels);
        $this->assertContains("private-user.{$reporter->id}", $channels);

        $payload = $event->broadcastWith();
        $this->assertEquals('TKT-202602-ABC12', $payload['ticket_code']);
        $this->assertEquals('distribution_fraud', $payload['category']);
        $this->assertEquals('high', $payload['priority']);

        // Anti Data Leak: Anonimitas pengadu terlindungi dari socket broadcast
        $this->assertArrayNotHasKey('reporter_phone', $payload);
        $this->assertArrayNotHasKey('reporter_email', $payload);
    }

    /**
     * 8. LedgerEntryCreatedEvent: Broadcast mutasi buku besar ke channel organisasi.
     */
    public function test_ledger_entry_created_event_broadcast_to_organization(): void
    {
        $org = Organization::factory()->create();
        $user = User::factory()->create(['organization_id' => $org->id]);

        $transaction = FundTransaction::create([
            'organization_id' => $org->id,
            'created_by' => $user->id,
            'transaction_code' => 'TRX-2026-777',
            'type' => 'credit_donation',
            'amount' => 5000000.00,
            'balance_after' => 5000000.00,
            'description' => 'Penerimaan donasi zakat fitrah',
            'transaction_date' => now(),
        ]);

        $event = new LedgerEntryCreatedEvent($transaction);

        $channels = array_map(fn ($c) => (string) $c, $event->broadcastOn());
        $this->assertContains("private-organization.{$org->id}", $channels);

        $payload = $event->broadcastWith();
        $this->assertEquals('credit_donation', $payload['type']);
        $this->assertEquals(5000000.00, $payload['amount']);
        $this->assertEquals('ledger.entry_created', $payload['event']);
    }
}
