<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class UiDesignSystemTest extends TestCase
{
    /**
     * Test button component renders with different variants and tags.
     */
    public function test_button_component_renders_correctly(): void
    {
        // Standard primary button
        $btn = Blade::render('<x-button icon="plus">Tambah Donasi</x-button>');
        $this->assertStringContainsString('Tambah Donasi', $btn);
        $this->assertStringContainsString('bg-brand-600', $btn);
        $this->assertStringContainsString('data-lucide="plus"', $btn);
        $this->assertStringContainsString('<button', $btn);

        // Danger anchor button
        $linkBtn = Blade::render('<x-button href="/delete" variant="danger">Hapus</x-button>');
        $this->assertStringContainsString('<a href="/delete"', $linkBtn);
        $this->assertStringContainsString('bg-rose-600', $linkBtn);
        $this->assertStringContainsString('Hapus', $linkBtn);
    }

    /**
     * Test card component renders with header, title, and footer.
     */
    public function test_card_component_renders_header_and_footer(): void
    {
        $card = Blade::render('<x-card title="Statistik Penyaluran" subtitle="Rekap per periode" footer="Terakhir diperbarui hari ini">Isi Konten Card</x-card>');
        $this->assertStringContainsString('Statistik Penyaluran', $card);
        $this->assertStringContainsString('Rekap per periode', $card);
        $this->assertStringContainsString('Isi Konten Card', $card);
        $this->assertStringContainsString('Terakhir diperbarui hari ini', $card);
    }

    /**
     * Test badge component renders with variants and dot indicator.
     */
    public function test_badge_component_renders_variants_and_dots(): void
    {
        $successBadge = Blade::render('<x-badge variant="success" dot>Terverifikasi</x-badge>');
        $this->assertStringContainsString('Terverifikasi', $successBadge);
        $this->assertStringContainsString('bg-emerald-50', $successBadge);
        $this->assertStringContainsString('bg-emerald-500', $successBadge); // dot color

        $dangerBadge = Blade::render('<x-badge variant="danger">Ditolak</x-badge>');
        $this->assertStringContainsString('Ditolak', $dangerBadge);
        $this->assertStringContainsString('bg-rose-50', $dangerBadge);
    }

    /**
     * Test modal component renders with dialog attributes and title.
     */
    public function test_modal_component_renders_accessible_dialog(): void
    {
        $modal = Blade::render('<x-modal name="confirm-delete" title="Konfirmasi Hapus Data">Apakah Anda yakin?</x-modal>');
        $this->assertStringContainsString('role="dialog"', $modal);
        $this->assertStringContainsString('aria-modal="true"', $modal);
        $this->assertStringContainsString('Konfirmasi Hapus Data', $modal);
        $this->assertStringContainsString('Apakah Anda yakin?', $modal);
        $this->assertStringContainsString("if (\$event.detail === 'confirm-delete') show = true", $modal);
    }

    /**
     * Test table component renders table structure with slots.
     */
    public function test_table_component_renders_proper_structure(): void
    {
        $table = Blade::render('
            <x-table>
                <x-slot:header>
                    <tr><th>Nama</th><th>Status</th></tr>
                </x-slot:header>
                <tr><td>Budi</td><td>Aktif</td></tr>
            </x-table>
        ');
        $this->assertStringContainsString('<table', $table);
        $this->assertStringContainsString('<th>Nama</th>', $table);
        $this->assertStringContainsString('<td>Budi</td>', $table);
    }

    /**
     * Test empty state component renders icon, title, and action slot.
     */
    public function test_empty_state_component_renders_content(): void
    {
        $empty = Blade::render('<x-empty-state icon="package" title="Belum Ada Barang" description="Silakan input barang donasi"><button>Input Barang</button></x-empty-state>');
        $this->assertStringContainsString('data-lucide="package"', $empty);
        $this->assertStringContainsString('Belum Ada Barang', $empty);
        $this->assertStringContainsString('Silakan input barang donasi', $empty);
        $this->assertStringContainsString('<button>Input Barang</button>', $empty);
    }

    /**
     * Test form inputs render with labels, placeholders, and attributes.
     */
    public function test_form_inputs_render_properly(): void
    {
        $input = Blade::render('<x-input label="Nama Lengkap" name="name" placeholder="Masukkan nama" required />');
        $this->assertStringContainsString('Nama Lengkap', $input);
        $this->assertStringContainsString('name="name"', $input);
        $this->assertStringContainsString('placeholder="Masukkan nama"', $input);
        $this->assertStringContainsString('required', $input);

        $select = Blade::render('<x-select label="Kategori" name="category_id"><option value="1">Uang</option></x-select>');
        $this->assertStringContainsString('Kategori', $select);
        $this->assertStringContainsString('name="category_id"', $select);
        $this->assertStringContainsString('<option value="1">Uang</option>', $select);

        $textarea = Blade::render('<x-textarea label="Keterangan" name="notes" placeholder="Catatan..."></x-textarea>');
        $this->assertStringContainsString('Keterangan', $textarea);
        $this->assertStringContainsString('name="notes"', $textarea);
    }

    /**
     * Test dropdown component renders trigger and panel with Alpine directives.
     */
    public function test_dropdown_component_renders_trigger_and_panel(): void
    {
        $dropdown = Blade::render('
            <x-dropdown>
                <x-slot:trigger><button>Opsi</button></x-slot:trigger>
                <x-slot:content><a href="#">Edit</a></x-slot:content>
            </x-dropdown>
        ');
        $this->assertStringContainsString('x-data="{ open: false }"', $dropdown);
        $this->assertStringContainsString('<button>Opsi</button>', $dropdown);
        $this->assertStringContainsString('<a href="#">Edit</a>', $dropdown);
    }

    /**
     * Test loading state component renders spinner and wire:loading.
     */
    public function test_loading_state_component_renders_spinner(): void
    {
        $loading = Blade::render('<x-loading-state target="save" text="Menyimpan donasi..." />');
        $this->assertStringContainsString('wire:loading wire:target="save"', $loading);
        $this->assertStringContainsString('Menyimpan donasi...', $loading);
        $this->assertStringContainsString('animate-spin', $loading);
    }
}

