<?php

namespace App\Http\Controllers\Public;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\DonationProgram;
use App\Services\MoneyDonationService;
use App\Services\Payment\PaymentGatewayManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicDonationController extends Controller
{
    public function __construct(
        protected MoneyDonationService $moneyDonationService,
        protected PaymentGatewayManager $gatewayManager
    ) {}

    /**
     * Menampilkan katalog publik seluruh program donasi aktif.
     */
    public function programs(Request $request): View
    {
        $selectedCategory = $request->query('category');
        $search = $request->query('q');

        $categories = DonationCategory::withCount(['programs' => fn ($q) => $q->published()])->get();

        $query = DonationProgram::with(['organization', 'category'])
            ->published()
            ->latest();

        if ($selectedCategory) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $selectedCategory));
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $programs = $query->paginate(9)->withQueryString();

        return view('public.programs.index', [
            'programs' => $programs,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'search' => $search,
        ]);
    }

    /**
     * Menampilkan rincian lengkap program donasi.
     */
    public function programDetail(string $slug): View
    {
        $program = DonationProgram::withoutGlobalScopes()
            ->with(['organization', 'category'])
            ->where('slug', $slug)
            ->firstOrFail();

        // 5 Donasi terakhir yang terverifikasi untuk program ini
        $recentDonations = Donation::withoutGlobalScopes()
            ->where('donation_program_id', $program->id)
            ->where('status', 'verified')
            ->latest('verified_at')
            ->take(5)
            ->get();

        return view('public.programs.show', [
            'program' => $program,
            'recentDonations' => $recentDonations,
        ]);
    }

    /**
     * Menampilkan formulir checkout pembayaran donasi.
     */
    public function checkoutForm(string $slug): View
    {
        $program = DonationProgram::withoutGlobalScopes()
            ->with(['organization', 'category'])
            ->where('slug', $slug)
            ->firstOrFail();

        $channels = config('payment.channels', []);
        $presetAmounts = config('payment.preset_amounts', [25000, 50000, 100000, 250000, 500000, 1000000]);

        return view('public.donations.checkout', [
            'program' => $program,
            'channels' => $channels,
            'presetAmounts' => $presetAmounts,
        ]);
    }

    /**
     * Memproses checkout donasi dan mengarahkan ke instruksi pembayaran realtime.
     */
    public function processCheckout(Request $request, string $slug): RedirectResponse
    {
        $program = DonationProgram::withoutGlobalScopes()
            ->with('organization')
            ->where('slug', $slug)
            ->firstOrFail();

        $validated = $request->validate([
            'nominal_amount' => ['required', 'numeric', 'min:10000'],
            'payment_method' => ['required', 'string', 'in:manual_bank_transfer,qris,bca_va,bni_va,bri_va,mandiri_va,gopay,shopeepay'],
            'donor_name' => ['nullable', 'string', 'max:255'],
            'donor_email' => ['nullable', 'email', 'max:255'],
            'donor_phone' => ['nullable', 'string', 'max:30'],
            'is_anonymous' => ['nullable', 'boolean'],
            'donor_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'nominal_amount.required' => 'Nominal donasi wajib diisi.',
            'nominal_amount.min' => 'Nominal donasi minimal adalah Rp 10.000.',
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
        ]);

        $validated['organization_id'] = $program->organization_id;
        $validated['donation_program_id'] = $program->id;
        $validated['is_anonymous'] = $request->boolean('is_anonymous');

        $user = auth()->user();
        $donation = $this->moneyDonationService->initiateDonation($validated, $user);

        return redirect()->route('public.donations.pay', ['code' => $donation->donation_code])
            ->with('success', 'Instruksi pembayaran realtime telah diterbitkan. Silakan selesaikan pembayaran.');
    }

    /**
     * Halaman instruksi pembayaran realtime (QRIS / VA / E-Wallet / Transfer).
     */
    public function paymentScreen(string $code): View|RedirectResponse
    {
        $donation = Donation::withoutGlobalScopes()
            ->with(['program', 'organization', 'payment'])
            ->where('donation_code', $code)
            ->firstOrFail();

        $payment = $donation->payment;

        // Jika sudah lunas, langsung arahkan ke halaman sukses
        if ($payment && $payment->payment_status === 'paid') {
            return redirect()->route('public.donations.success', ['code' => $code]);
        }

        $payload = $payment?->gateway_payload ?: [];

        return view('public.donations.pay', [
            'donation' => $donation,
            'payment' => $payment,
            'payload' => $payload,
            'isSimulator' => config('payment.simulator.enabled', false),
        ]);
    }

    /**
     * Halaman bukti tanda terima donasi sah (Receipt & Thank You).
     */
    public function paymentSuccess(string $code): View
    {
        $donation = Donation::withoutGlobalScopes()
            ->with(['program', 'organization', 'payment', 'verifiedByUser'])
            ->where('donation_code', $code)
            ->firstOrFail();

        return view('public.donations.success', [
            'donation' => $donation,
            'payment' => $donation->payment,
        ]);
    }
}

