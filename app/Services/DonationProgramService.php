<?php

namespace App\Services;

use App\Models\DonationCategory;
use App\Models\DonationProgram;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DonationProgramService extends BaseService
{
    /**
     * Mengambil daftar kategori donasi aktif.
     *
     * @return Collection<int, DonationCategory>
     */
    public function listCategories(User $user): Collection
    {
        return DonationCategory::where('is_active', true)->latest()->get();
    }

    /**
     * Membuat kategori donasi baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function createCategory(User $user, array $data): DonationCategory
    {
        $orgId = $user->organization_id;
        $slug = $this->generateUniqueCategorySlug($data['name'], $orgId);

        return DonationCategory::create([
            'organization_id' => $orgId,
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    /**
     * Memperbarui kategori donasi.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateCategory(DonationCategory $category, array $data): DonationCategory
    {
        if (isset($data['name']) && $data['name'] !== $category->name) {
            $data['slug'] = $this->generateUniqueCategorySlug($data['name'], $category->organization_id, $category->id);
        }

        $category->update($data);

        return $category->fresh();
    }

    /**
     * Menghapus kategori donasi.
     */
    public function deleteCategory(DonationCategory $category): void
    {
        $category->delete();
    }

    /**
     * Mengambil daftar program donasi untuk publik (Hanya yang berstatus active dan dipublikasikan).
     *
     * @param  array<string, mixed>  $filters
     */
    public function listPublicPrograms(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $page = $filters['page'] ?? request()->input('page', 1);
        $version = Cache::get('programs:version', 1);
        $cacheKey = "programs:public:v{$version}:" . md5(serialize($filters) . "_{$perPage}_{$page}");

        return Cache::remember($cacheKey, 600, function () use ($filters, $perPage) {
            $query = DonationProgram::query()
                ->withoutGlobalScopes() // Publik dapat melihat program lintas yayasan terverifikasi
                ->published()
                ->with(['category', 'organization'])
                ->latest();

            if (! empty($filters['category_id'])) {
                $query->where('donation_category_id', $filters['category_id']);
            }

            if (! empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('summary', 'like', "%{$search}%");
                });
            }

            if (isset($filters['is_urgent']) && $filters['is_urgent']) {
                $query->where('is_urgent', true);
            }

            return $query->paginate($perPage);
        });
    }

    /**
     * Membersihkan cache katalog program publik dan transparansi.
     */
    public function flushPublicProgramsCache(?string $slug = null): void
    {
        Cache::forever('programs:version', ((int) Cache::get('programs:version', 1)) + 1);
        Cache::forever('transparency:version', ((int) Cache::get('transparency:version', 1)) + 1);

        if ($slug) {
            Cache::forget("program:public:slug:{$slug}");
        }
    }

    /**
     * Mengambil daftar program donasi untuk admin yayasan (Mencakup draft, suspended, non-published).
     *
     * @param  array<string, mixed>  $filters
     */
    public function listAdminPrograms(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = DonationProgram::query()
            ->with(['category', 'creator'])
            ->latest();

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where('title', 'like', "%{$search}%");
        }

        return $query->paginate($perPage);
    }

    /**
     * Membuat program donasi baru.
     *
     * @param  array<string, mixed>  $data
     * @param  mixed  $imageFile
     */
    public function createProgram(User $user, array $data, mixed $imageFile = null): DonationProgram
    {
        $orgId = ! empty($data['organization_id']) ? (int) $data['organization_id'] : $user->organization_id;
        $slug = $this->generateUniqueProgramSlug($data['title'], $orgId);

        $imagePath = null;
        if ($imageFile) {
            $imagePath = $imageFile->store('donations/programs', 'public');
        }

        $created = DonationProgram::create([
            'organization_id' => $orgId,
            'donation_category_id' => $data['donation_category_id'],
            'created_by' => $user->id,
            'title' => $data['title'],
            'slug' => $slug,
            'summary' => $data['summary'] ?? null,
            'description' => $data['description'],
            'target_amount' => $data['target_amount'],
            'collected_amount' => 0.00,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?? null,
            'status' => $data['status'] ?? 'active',
            'featured_image' => $imagePath,
            'is_published' => $data['is_published'] ?? true,
            'is_urgent' => $data['is_urgent'] ?? false,
        ]);

        $this->flushPublicProgramsCache();

        return $created;
    }

    /**
     * Memperbarui program donasi.
     *
     * @param  array<string, mixed>  $data
     * @param  mixed  $imageFile
     */
    public function updateProgram(DonationProgram $program, array $data, mixed $imageFile = null): DonationProgram
    {
        $oldSlug = $program->slug;

        if (isset($data['title']) && $data['title'] !== $program->title) {
            $data['slug'] = $this->generateUniqueProgramSlug($data['title'], $program->organization_id, $program->id);
        }

        if ($imageFile) {
            if ($program->featured_image && Storage::disk('public')->exists($program->featured_image)) {
                Storage::disk('public')->delete($program->featured_image);
            }
            $data['featured_image'] = $imageFile->store('donations/programs', 'public');
        }

        $program->update($data);

        $this->flushPublicProgramsCache($oldSlug);
        if (isset($data['slug']) && $data['slug'] !== $oldSlug) {
            $this->flushPublicProgramsCache($data['slug']);
        }

        return $program->fresh();
    }

    /**
     * Mengubah status publikasi program donasi (Publish / Unpublish).
     */
    public function togglePublish(DonationProgram $program, ?bool $publish = null): DonationProgram
    {
        $newState = $publish !== null ? $publish : ! $program->is_published;
        $program->update(['is_published' => $newState]);

        $this->flushPublicProgramsCache($program->slug);

        return $program->fresh();
    }

    /**
     * Mengubah status operasional program donasi (draft, active, completed, suspended).
     */
    public function updateStatus(DonationProgram $program, string $status): DonationProgram
    {
        $program->update(['status' => $status]);

        $this->flushPublicProgramsCache($program->slug);

        return $program->fresh();
    }

    /**
     * Menghapus program donasi.
     */
    public function deleteProgram(DonationProgram $program): void
    {
        $slug = $program->slug;
        $program->delete();

        $this->flushPublicProgramsCache($slug);
    }

    /**
     * Membuat slug unik untuk kategori donasi dalam satu organisasi.
     */
    protected function generateUniqueCategorySlug(string $name, ?int $orgId, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $counter = 1;

        while (DonationCategory::where('organization_id', $orgId)
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * Membuat slug unik untuk program donasi dalam satu organisasi.
     */
    protected function generateUniqueProgramSlug(string $title, ?int $orgId, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($title);
        $slug = $baseSlug;
        $counter = 1;

        while (DonationProgram::where('organization_id', $orgId)
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}

