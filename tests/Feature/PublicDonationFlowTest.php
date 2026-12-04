<?php

namespace Tests\Feature;

use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicDonationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $organization;
    protected DonationProgram $program;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->organization = Organization::factory()->create([
            'status' => 'active',
        ]);

        $category = DonationCategory::factory()->create([
            'name' => 'Kemanusiaan',
            'slug' => 'kemanusiaan',
        ]);

        $this->program = DonationProgram::factory()->create([
            'organization_id' => $this->organization->id,
            'donation_category_id' => $category->id,
            'title' => 'Bantuan Korban Banjir 2026',
            'slug' => 'bantuan-korban-banjir-2026',
            'status' => 'active',
            'is_published' => true,
            'target_amount' => 50000000,
            'collected_amount' => 12500000,
        ]);
    }

    public function test_public_can_view_programs_catalog(): void
    {
        $response = $this->get('/programs');

        $response->assertStatus(200)
            ->assertSee('Pilih Program Donasi yang Ingin Anda Bantu')
            ->assertSee('Bantuan Korban Banjir 2026');
    }

    public function test_public_can_view_program_detail_and_donate_button(): void
    {
        $response = $this->get("/programs/{$this->program->slug}");

        $response->assertStatus(200)
            ->assertSee($this->program->title)
            ->assertSee('Donasi Sekarang')
            ->assertSee('Dana Terkumpul');
    }

    public function test_public_can_view_checkout_page_with_payment_channels(): void
    {
        $response = $this->get("/donate/{$this->program->slug}");

        $response->assertStatus(200)
            ->assertSee('Pilih Nominal Donasi')
            ->assertSee('Pilih Metode Pembayaran Realtime')
            ->assertSee('QRIS Realtime')
            ->assertSee('BCA Virtual Account')
            ->assertSee('Mandiri Virtual Account')
            ->assertSee('GoPay')
            ->assertSee('ShopeePay');
    }

    public function test_public_can_submit_checkout_and_redirects_to_pay_screen(): void
    {
        $response = $this->post("/donate/{$this->program->slug}", [
            'nominal_amount' => 100000,
            'payment_method' => 'qris',
            'donor_name' => 'Fauzi Rahman',
            'donor_email' => 'fauzi@example.com',
            'donor_phone' => '081234567890',
            'is_anonymous' => '0',
            'donor_notes' => 'Semoga lekas surut.',
        ]);

        $donation = Donation::where('donor_name', 'Fauzi Rahman')->first();
        $this->assertNotNull($donation);

        $response->assertRedirect(route('public.donations.pay', ['code' => $donation->donation_code]));
    }

    public function test_public_can_view_payment_screen_with_instructions(): void
    {
        $donation = Donation::create([
            'organization_id' => $this->organization->id,
            'donation_program_id' => $this->program->id,
            'donation_code' => 'DON-PAY-TEST-001',
            'type' => 'money',
            'donor_name' => 'Donatur Layar',
            'status' => 'pending',
        ]);

        $payment = DonationPayment::create([
            'donation_id' => $donation->id,
            'payment_method' => 'qris',
            'gateway_reference' => 'SIM-PAY-001',
            'nominal_amount' => 100000,
            'total_amount' => 100000,
            'payment_status' => 'pending',
            'expired_at' => now()->addMinutes(15),
            'gateway_payload' => [
                'qr_url' => 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=TEST',
                'instructions' => [
                    'Buka aplikasi m-Banking atau E-Wallet.',
                    'Scan kode QRIS di atas.',
                ],
            ],
        ]);

        $response = $this->get("/donations/{$donation->donation_code}/pay");

        $response->assertStatus(200)
            ->assertSee('Selesaikan Pembayaran Donasi')
            ->assertSee('DON-PAY-TEST-001')
            ->assertSee('Total Tagihan')
            ->assertSee('Pindai QRIS Menggunakan Aplikasi Bank atau E-Wallet Apa Saja');
    }

    public function test_public_can_view_success_receipt_page(): void
    {
        $donation = Donation::create([
            'organization_id' => $this->organization->id,
            'donation_program_id' => $this->program->id,
            'donation_code' => 'DON-SUCCESS-001',
            'type' => 'money',
            'donor_name' => 'Dermawan Mulia',
            'status' => 'verified',
            'verified_at' => now(),
        ]);

        DonationPayment::create([
            'donation_id' => $donation->id,
            'payment_method' => 'bca_va',
            'gateway_reference' => 'SIM-SUCCESS-001',
            'nominal_amount' => 500000,
            'total_amount' => 500000,
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);

        $response = $this->get("/donations/{$donation->donation_code}/success");

        $response->assertStatus(200)
            ->assertSee('Terima Kasih, Orang Baik!')
            ->assertSee('Tanda Terima Digital Resmi')
            ->assertSee('DON-SUCCESS-001')
            ->assertSee('Dermawan Mulia')
            ->assertSee('Rp 500.000');
    }

    public function test_api_documentation_page_and_openapi_json_are_accessible(): void
    {
        $docsPage = $this->get('/api/documentation');
        $docsPage->assertStatus(200)
            ->assertSee('Dokumentasi API SocialCare')
            ->assertSee('Realtime Payment Gateway');

        $jsonSpec = $this->getJson('/api/v1/openapi.json');
        $jsonSpec->assertStatus(200)
            ->assertJsonPath('openapi', '3.0.3')
            ->assertJsonPath('info.title', 'SocialCare Enterprise Multi-Tenant API');
    }
}

