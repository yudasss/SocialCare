<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class DesignSystemComponentsTest extends TestCase
{
    /**
     * 1. Komponen x-button me-render tombol dengan varian primary, danger, outline, dan link href secara benar.
     */
    public function test_button_component_renders_variants_and_links(): void
    {
        // 1. Primary Button
        $htmlBtn = Blade::render('<x-button variant="primary" type="submit">Simpan Perubahan</x-button>');
        $this->assertStringContainsString('Simpan Perubahan', $htmlBtn);
        $this->assertStringContainsString('type="submit"', $htmlBtn);
        $this->assertStringContainsString('bg-brand-600', $htmlBtn);

        // 2. Danger Button
        $htmlDanger = Blade::render('<x-button variant="danger">Hapus Data</x-button>');
        $this->assertStringContainsString('bg-rose-600', $htmlDanger);

        // 3. Link Button
        $htmlLink = Blade::render('<x-button variant="outline" href="/dashboard">Kembali</x-button>');
        $this->assertStringContainsString('<a href="/dashboard"', $htmlLink);
        $this->assertStringContainsString('border-slate-300', $htmlLink);
    }

    /**
     * 2. Komponen x-input me-render label, placeholder, status required, dan pesan error validasi.
     */
    public function test_input_component_renders_labels_and_error_states(): void
    {
        // Input normal
        $htmlNormal = Blade::render('<x-input label="Nomor Induk Kependudukan (NIK)" name="nik" placeholder="16 digit NIK" required />');
        $this->assertStringContainsString('Nomor Induk Kependudukan (NIK)', $htmlNormal);
        $this->assertStringContainsString('name="nik"', $htmlNormal);
        $this->assertStringContainsString('placeholder="16 digit NIK"', $htmlNormal);
        $this->assertStringContainsString('*', $htmlNormal);

        // Input dengan error validasi
        $errors = new ViewErrorBag;
        $errors->put('default', new \Illuminate\Support\MessageBag(['nik' => ['NIK wajib 16 digit numerik.']]));
        view()->share('errors', $errors);

        $htmlError = Blade::render('<x-input label="NIK" name="nik" />');
        $this->assertStringContainsString('NIK wajib 16 digit numerik.', $htmlError);
        $this->assertStringContainsString('border-rose-400', $htmlError);
    }

    /**
     * 3. Komponen x-card me-render container dengan title, subtitle, slot body, dan footer.
     */
    public function test_card_component_renders_title_and_slots(): void
    {
        $html = Blade::render('
            <x-card title="Rincian Donasi" subtitle="Transaksi #DON-001">
                <p>Isi rincian donasi publik</p>
                <x-slot:footer>Catatan kaki kartu</x-slot:footer>
            </x-card>
        ');

        $this->assertStringContainsString('Rincian Donasi', $html);
        $this->assertStringContainsString('Transaksi #DON-001', $html);
        $this->assertStringContainsString('Isi rincian donasi publik', $html);
        $this->assertStringContainsString('Catatan kaki kartu', $html);
    }

    /**
     * 4. Komponen x-table me-render header, body slot, dan wrapper overflow responsif.
     */
    public function test_table_component_renders_structure_responsively(): void
    {
        $html = Blade::render('
            <x-table>
                <x-slot:header>
                    <tr><th>Nama Mustahik</th><th>Status</th></tr>
                </x-slot:header>
                <tr><td>Bapak Joko</td><td>Disetujui</td></tr>
            </x-table>
        ');

        $this->assertStringContainsString('Nama Mustahik', $html);
        $this->assertStringContainsString('Bapak Joko', $html);
        $this->assertStringContainsString('overflow-x-auto', $html);
    }

    /**
     * 5. Komponen x-badge me-render varian status semantik dan dot indikator.
     */
    public function test_badge_component_renders_semantic_variants(): void
    {
        $htmlSuccess = Blade::render('<x-badge variant="success" dot>Terverifikasi</x-badge>');
        $this->assertStringContainsString('bg-emerald-50', $htmlSuccess);
        $this->assertStringContainsString('bg-emerald-500', $htmlSuccess); // dot color
        $this->assertStringContainsString('Terverifikasi', $htmlSuccess);

        $htmlWarning = Blade::render('<x-badge variant="warning">Menunggu Survei</x-badge>');
        $this->assertStringContainsString('bg-amber-50', $htmlWarning);
    }

    /**
     * 6. Komponen x-modal me-render dialog interaktif berbasis Alpine.js.
     */
    public function test_modal_component_renders_dialog_structure(): void
    {
        $html = Blade::render('
            <x-modal name="test-modal" title="Formulir Verifikasi">
                <p>Isi modal formulir</p>
            </x-modal>
        ');

        $this->assertStringContainsString('Formulir Verifikasi', $html);
        $this->assertStringContainsString('x-data="{ show: false }"', $html);
        $this->assertStringContainsString('role="dialog"', $html);
    }

    /**
     * 7. Komponen x-confirm-modal me-render dialog konfirmasi aksi kritis dengan tombol aksi semantik.
     */
    public function test_confirm_modal_renders_properly(): void
    {
        $html = Blade::render('
            <x-confirm-modal name="delete-beneficiary"
                             title="Hapus Data Mustahik"
                             message="Apakah Anda yakin ingin menghapus data penerima manfaat ini?"
                             variant="danger"
                             confirmText="Ya, Hapus" />
        ');

        $this->assertStringContainsString('Hapus Data Mustahik', $html);
        $this->assertStringContainsString('Apakah Anda yakin ingin menghapus data', $html);
        $this->assertStringContainsString('Ya, Hapus', $html);
        $this->assertStringContainsString('bg-rose-50 text-rose-600', $html);
    }

    /**
     * 8. Komponen x-skeleton me-render loading skeleton beranimasi pulse untuk text, stat, dan table.
     */
    public function test_skeleton_component_renders_pulse_states(): void
    {
        // Text skeleton
        $htmlText = Blade::render('<x-skeleton type="text" :lines="3" />');
        $this->assertStringContainsString('animate-pulse', $htmlText);

        // Stat skeleton
        $htmlStat = Blade::render('<x-skeleton type="stat" />');
        $this->assertStringContainsString('animate-pulse', $htmlStat);

        // Table skeleton
        $htmlTable = Blade::render('<x-skeleton type="table" :rows="3" :cols="3" />');
        $this->assertStringContainsString('animate-pulse', $htmlTable);
    }

    /**
     * 9. Komponen x-empty-state me-render visual state ketika data kosong.
     */
    public function test_empty_state_renders_title_description_and_slot(): void
    {
        $html = Blade::render('
            <x-empty-state title="Belum Ada Pengajuan" description="Silakan buat pengajuan bantuan baru.">
                <x-button variant="primary" href="/beneficiary/apply">Ajukan Sekarang</x-button>
            </x-empty-state>
        ');

        $this->assertStringContainsString('Belum Ada Pengajuan', $html);
        $this->assertStringContainsString('Silakan buat pengajuan bantuan baru.', $html);
        $this->assertStringContainsString('Ajukan Sekarang', $html);
    }

    /**
     * 10. Komponen x-stat-card me-render kartu metrik dashboard terstandarisasi untuk seluruh role.
     */
    public function test_stat_card_renders_metric_values_and_colors(): void
    {
        $html = Blade::render('
            <x-stat-card title="Total Saldo Kas"
                         value="Rp 125.000.000"
                         subtext="Terverifikasi MySQL"
                         color="emerald"
                         icon="wallet" />
        ');

        $this->assertStringContainsString('Total Saldo Kas', $html);
        $this->assertStringContainsString('uppercase', $html);
        $this->assertStringContainsString('Rp 125.000.000', $html);
        $this->assertStringContainsString('Terverifikasi MySQL', $html);
        $this->assertStringContainsString('bg-emerald-50 text-emerald-600', $html);
    }
}
