<?php

namespace App\Livewire\Donor;

use App\Models\Donation;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class DonationHistory extends Component
{
    use WithPagination;

    // Filters
    public string $search = '';
    public string $typeFilter = '';
    public string $statusFilter = '';
    public int $perPage = 10;

    // Modal Receipt / Detail
    public bool $showReceiptModal = false;
    public ?Donation $selectedDonation = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function viewReceipt(int $donationId): void
    {
        $donation = Donation::withoutGlobalScopes()
            ->with(['donationProgram', 'payment', 'items.itemCategory', 'organization'])
            ->where('user_id', Auth::id())
            ->findOrFail($donationId);

        $this->selectedDonation = $donation;
        $this->showReceiptModal = true;
    }

    public function render(): View
    {
        $userId = Auth::id();

        $query = Donation::withoutGlobalScopes()
            ->with(['donationProgram', 'payment', 'items', 'organization'])
            ->where('user_id', $userId)
            ->when(! empty($this->search), function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('donation_code', 'like', $term)
                        ->orWhereHas('donationProgram', fn ($p) => $p->where('title', 'like', $term));
                });
            })
            ->when(! empty($this->typeFilter), function ($q) {
                $q->where('type', $this->typeFilter);
            })
            ->when(! empty($this->statusFilter), function ($q) {
                $q->where('status', $this->statusFilter);
            })
            ->latest('id');

        $donations = $query->paginate($this->perPage);

        // Donor Statistics
        $baseQuery = Donation::withoutGlobalScopes()->where('user_id', $userId);
        $totalMoneyDonated = (clone $baseQuery)
            ->where('type', 'money')
            ->where('status', 'verified')
            ->with('payment')
            ->get()
            ->sum(fn ($d) => $d->payment?->total_amount ?? 0);

        $totalGoodsCount = (clone $baseQuery)->where('type', 'goods')->where('status', 'verified')->count();
        $totalVerified = (clone $baseQuery)->where('status', 'verified')->count();
        $totalPending = (clone $baseQuery)->where('status', 'pending')->count();

        return view('livewire.donor.donation-history', [
            'donations' => $donations,
            'totalMoneyDonated' => $totalMoneyDonated,
            'totalGoodsCount' => $totalGoodsCount,
            'totalVerified' => $totalVerified,
            'totalPending' => $totalPending,
        ]);
    }
}

