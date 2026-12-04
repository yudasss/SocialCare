<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Donation;
use App\Models\DonationItem;
use App\Models\DonationProgram;
use App\Models\ItemCategory;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GoodsDonationService extends BaseService
{
    /**
     * Mengambil daftar kategori barang untuk suatu organisasi.
     */
    public function listCategories(?int $organizationId = null): Collection
    {
        $query = ItemCategory::withoutGlobalScopes();

        if ($organizationId !== null) {
            $query->where('organization_id', $organizationId);
        }

        return $query->latest('id')->get();
    }

    /**
     * Membuat kategori barang donasi baru.
     */
    public function createCategory(array $data, int $organizationId): ItemCategory
    {
        $slug = Str::slug($data['name']);
        $originalSlug = $slug;
        $counter = 1;

        while (ItemCategory::withoutGlobalScopes()->where('organization_id', $organizationId)->where('slug', $slug)->exists()) {
            $slug = "{$originalSlug}-{$counter}";
            $counter++;
        }

        return ItemCategory::create([
            'organization_id' => $organizationId,
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
        ]);
    }

    /**
     * Memperbarui kategori barang donasi.
     */
    public function updateCategory(ItemCategory $category, array $data): ItemCategory
    {
        $payload = ['description' => $data['description'] ?? $category->description];

        if (isset($data['name']) && $data['name'] !== $category->name) {
            $payload['name'] = $data['name'];
            $slug = Str::slug($data['name']);
            $originalSlug = $slug;
            $counter = 1;

            while (ItemCategory::withoutGlobalScopes()
                ->where('organization_id', $category->organization_id)
                ->where('slug', $slug)
                ->where('id', '!=', $category->id)
                ->exists()) {
                $slug = "{$originalSlug}-{$counter}";
                $counter++;
            }

            $payload['slug'] = $slug;
        }

        $category->update($payload);

        return $category->fresh();
    }

    /**
     * Menghapus kategori barang donasi.
     */
    public function deleteCategory(ItemCategory $category): bool
    {
        if ($category->items()->exists()) {
            throw new BusinessException('Kategori ini tidak dapat dihapus karena masih memiliki barang donasi terkait.');
        }

        return $category->delete();
    }

    /**
     * Menginisiasi transaksi donasi barang (mendukung donatur terdaftar & tamu/anonim).
     */
    public function initiateGoodsDonation(array $data, ?User $user = null): Donation
    {
        $organization = Organization::findOrFail($data['organization_id']);

        if (! $organization->isActive()) {
            throw new BusinessException('Organisasi tujuan donasi saat ini sedang tidak aktif.');
        }

        $program = null;
        if (! empty($data['donation_program_id'])) {
            $program = DonationProgram::withoutGlobalScopes()->findOrFail($data['donation_program_id']);

            if ((int) $program->organization_id !== (int) $organization->id) {
                throw new BusinessException('Program donasi yang dipilih bukan milik organisasi tujuan.');
            }

            if ($program->status !== 'active' || ! $program->is_published) {
                throw new BusinessException('Program donasi yang dipilih sedang tidak aktif atau belum dipublikasikan.');
            }
        }

        $userId = $user?->id;
        $donorName = $data['donor_name'] ?? $user?->name ?? 'Hamba Allah';
        $donorEmail = $data['donor_email'] ?? $user?->email;
        $donorPhone = $data['donor_phone'] ?? $user?->profile?->phone_number;
        $isAnonymous = isset($data['is_anonymous'])
            ? (bool) $data['is_anonymous']
            : (bool) ($user?->profile?->is_anonymous_default ?? false);

        do {
            $donationCode = 'DON-BRG-'.date('Ymd').'-'.strtoupper(Str::random(6));
        } while (Donation::withoutGlobalScopes()->where('donation_code', $donationCode)->exists());

        return DB::transaction(function () use (
            $organization,
            $program,
            $userId,
            $donationCode,
            $donorName,
            $donorEmail,
            $donorPhone,
            $isAnonymous,
            $data
        ) {
            $donation = Donation::create([
                'organization_id' => $organization->id,
                'donation_program_id' => $program?->id,
                'user_id' => $userId,
                'donation_code' => $donationCode,
                'type' => 'goods',
                'delivery_method' => $data['delivery_method'] ?? 'courier',
                'courier_name' => $data['courier_name'] ?? null,
                'tracking_number' => $data['tracking_number'] ?? null,
                'donor_name' => $donorName,
                'donor_email' => $donorEmail,
                'donor_phone' => $donorPhone,
                'is_anonymous' => $isAnonymous,
                'status' => 'pending',
                'donor_notes' => $data['donor_notes'] ?? null,
            ]);

            foreach ($data['items'] as $itemData) {
                // Validasi bahwa kategori barang benar-benar milik organisasi tujuan
                $category = ItemCategory::withoutGlobalScopes()->findOrFail($itemData['item_category_id']);
                if ((int) $category->organization_id !== (int) $organization->id) {
                    throw new BusinessException("Kategori barang '{$category->name}' tidak terdaftar pada organisasi ini.");
                }

                DonationItem::create([
                    'donation_id' => $donation->id,
                    'item_category_id' => $category->id,
                    'item_name' => $itemData['item_name'],
                    'quantity' => $itemData['quantity'],
                    'unit' => $itemData['unit'],
                    'estimated_value' => $itemData['estimated_value'] ?? 0.00,
                    'condition' => $itemData['condition'] ?? 'good',
                    'status' => 'received',
                    'notes' => $itemData['notes'] ?? null,
                ]);
            }

            return $donation->load(['program', 'organization', 'items.category']);
        });
    }

    /**
     * Memperbarui informasi nomor resi / kurir pengiriman donasi barang.
     */
    public function updateDeliveryInfo(string $code, array $data): Donation
    {
        $donation = Donation::withoutGlobalScopes()
            ->with(['program', 'organization', 'items.category'])
            ->where('donation_code', $code)
            ->firstOrFail();

        if ($donation->status !== 'pending') {
            throw new BusinessException('Informasi pengiriman hanya dapat diperbarui untuk donasi barang yang masih berstatus pending.');
        }

        $donation->update([
            'delivery_method' => $data['delivery_method'] ?? $donation->delivery_method,
            'courier_name' => $data['courier_name'] ?? $donation->courier_name,
            'tracking_number' => $data['tracking_number'] ?? $donation->tracking_number,
        ]);

        return $donation->fresh(['program', 'organization', 'items.category']);
    }

    /**
     * Mengonfirmasi penerimaan fisik barang donasi dan menentukan lokasi gudang penyimpanan.
     */
    public function receiveAndVerifyDonation(Donation $donation, User $adminUser, array $itemsData = []): Donation
    {
        if ($donation->status === 'verified') {
            throw new BusinessException('Donasi barang ini sudah diverifikasi dan dicatat sebelumnya.');
        }

        if ($donation->type !== 'goods') {
            throw new BusinessException('Hanya donasi berjenis barang yang dapat diproses pada fungsi ini.');
        }

        return DB::transaction(function () use ($donation, $adminUser, $itemsData) {
            $donation->update([
                'status' => 'verified',
                'verified_by' => $adminUser->id,
                'verified_at' => now(),
                'received_at' => now(),
            ]);

            // Memperbarui lokasi gudang dan kuantitas per item
            if (! empty($itemsData)) {
                foreach ($itemsData as $itemUpdate) {
                    if (isset($itemUpdate['id'])) {
                        $item = DonationItem::where('donation_id', $donation->id)->find($itemUpdate['id']);
                        if ($item) {
                            $item->update([
                                'storage_location' => $itemUpdate['storage_location'] ?? $item->storage_location,
                                'status' => $itemUpdate['status'] ?? 'in_storage',
                                'notes' => $itemUpdate['notes'] ?? $item->notes,
                                'quantity' => $itemUpdate['quantity'] ?? $item->quantity,
                            ]);
                        }
                    }
                }
            } else {
                // Secara default, tandai semua item berstatus in_storage
                $donation->items()->update(['status' => 'in_storage']);
            }

            return $donation->fresh(['program', 'organization', 'items.category', 'verifiedByUser']);
        });
    }

    /**
     * Menolak donasi barang (misal barang rusak tidak layak atau dilarang).
     */
    public function rejectGoodsDonation(Donation $donation, User $adminUser, string $reason): Donation
    {
        if ($donation->status !== 'pending') {
            throw new BusinessException('Hanya transaksi donasi barang berstatus pending yang dapat ditolak.');
        }

        return DB::transaction(function () use ($donation, $adminUser, $reason) {
            $notes = trim($donation->donor_notes."\n[Alasan Penolakan: {$reason}]");

            $donation->update([
                'status' => 'rejected',
                'verified_by' => $adminUser->id,
                'verified_at' => now(),
                'donor_notes' => $notes,
            ]);

            $donation->items()->update([
                'status' => 'disposed',
            ]);

            return $donation->fresh(['program', 'organization', 'items.category', 'verifiedByUser']);
        });
    }

    /**
     * Mengambil daftar seluruh transaksi donasi barang bagi admin (terisolasi per tenant).
     */
    public function listGoodsDonations(array $filters = [], ?int $organizationId = null): LengthAwarePaginator
    {
        $query = Donation::withoutGlobalScopes()
            ->goods()
            ->with(['program:id,title,slug', 'organization:id,name,slug', 'items.category', 'user:id,name,email', 'verifiedByUser:id,name']);

        if ($organizationId !== null) {
            $query->where('organization_id', $organizationId);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['delivery_method'])) {
            $query->where('delivery_method', $filters['delivery_method']);
        }

        if (! empty($filters['donation_program_id'])) {
            $query->where('donation_program_id', $filters['donation_program_id']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('donation_code', 'like', "%{$search}%")
                    ->orWhere('donor_name', 'like', "%{$search}%")
                    ->orWhere('tracking_number', 'like', "%{$search}%");
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->latest()->paginate($perPage);
    }

    /**
     * Mengambil daftar inventaris stok barang di gudang yang siap disalurkan (real-time dari database).
     */
    public function listInventory(array $filters = [], ?int $organizationId = null): LengthAwarePaginator
    {
        $query = DonationItem::query()
            ->with(['category:id,name,slug', 'donation:id,donation_code,organization_id,status,created_at'])
            ->whereHas('donation', function ($q) use ($organizationId) {
                $q->where('status', 'verified');
                if ($organizationId !== null) {
                    $q->where('organization_id', $organizationId);
                }
            })
            ->whereIn('status', ['received', 'in_storage'])
            ->whereRaw('(quantity - distributed_quantity) > 0');

        if (! empty($filters['item_category_id'])) {
            $query->where('item_category_id', $filters['item_category_id']);
        }

        if (! empty($filters['storage_location'])) {
            $query->where('storage_location', 'like', "%{$filters['storage_location']}%");
        }

        if (! empty($filters['condition'])) {
            $query->where('condition', $filters['condition']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('item_name', 'like', "%{$search}%")
                    ->orWhere('storage_location', 'like', "%{$search}%")
                    ->orWhereHas('donation', fn ($sub) => $sub->where('donation_code', 'like', "%{$search}%"));
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->latest('id')->paginate($perPage);
    }
}

