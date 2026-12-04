<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OrganizationService extends BaseService
{
    /**
     * Mendapatkan daftar organisasi sesuai batasan tenant pengguna.
     */
    public function listOrganizations(User $user, int $perPage = 15): LengthAwarePaginator
    {
        $query = Organization::query()->latest();

        // Jika bukan Super Admin, batasi hanya melihat organisasinya sendiri
        if (! $user->isSuperAdmin()) {
            $query->where('id', $user->organization_id);
        }

        return $query->paginate($perPage);
    }

    /**
     * Membuat organisasi / yayasan baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function createOrganization(array $data): Organization
    {
        $slug = $this->generateUniqueSlug($data['name']);

        return Organization::create([
            'name' => $data['name'],
            'slug' => $slug,
            'email' => strtolower($data['email']),
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'province' => $data['province'] ?? null,
            'postal_code' => $data['postal_code'] ?? null,
            'legal_number' => $data['legal_number'] ?? null,
            'status' => $data['status'] ?? 'active',
            'settings' => $data['settings'] ?? [],
        ]);
    }

    /**
     * Memperbarui data profil organisasi.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateOrganization(Organization $organization, array $data): Organization
    {
        if (isset($data['name']) && $data['name'] !== $organization->name) {
            $data['slug'] = $this->generateUniqueSlug($data['name'], $organization->id);
        }

        if (isset($data['email'])) {
            $data['email'] = strtolower($data['email']);
        }

        $organization->update($data);

        return $organization->fresh();
    }

    /**
     * Memperbarui pengaturan khusus organisasi.
     *
     * @param  array<string, mixed>  $settings
     */
    public function updateSettings(Organization $organization, array $settings): Organization
    {
        $currentSettings = $organization->settings ?? [];
        $mergedSettings = array_merge($currentSettings, $settings);

        $organization->update(['settings' => $mergedSettings]);

        return $organization->fresh();
    }

    /**
     * Memperbarui file logo organisasi.
     */
    public function updateLogo(Organization $organization, $file): Organization
    {
        if ($organization->logo_path && Storage::disk('public')->exists($organization->logo_path)) {
            Storage::disk('public')->delete($organization->logo_path);
        }

        $path = $file->store('organizations/logos', 'public');
        $organization->update(['logo_path' => $path]);

        return $organization->fresh();
    }

    /**
     * Menghapus organisasi (Soft Delete).
     */
    public function deleteOrganization(Organization $organization): void
    {
        $organization->delete();
    }

    /**
     * Membuat slug unik untuk organisasi.
     */
    protected function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $counter = 1;

        while (Organization::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}

