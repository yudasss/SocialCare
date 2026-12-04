<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Donation\CreateDonationProgramRequest;
use App\Http\Requests\Donation\UpdateDonationProgramRequest;
use App\Models\DonationCategory;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Services\AuditLogService;
use App\Services\DonationProgramService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DonationProgramController extends Controller
{
    /**
     * Injeksi layanan program donasi dan audit log.
     */
    public function __construct(
        protected DonationProgramService $donationService,
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Menampilkan daftar direktori program kampanye donasi multi-tenant.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        // Verifikasi izin akses modul program donasi
        if (! $user->can('programs.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat modul program donasi.');
        }

        return view('admin.programs.index', [
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Menampilkan profil detail program donasi, capaian target, donasi masuk, alokasi dana, dan pembaruan.
     */
    public function show(Request $request, DonationProgram $program): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        // 1. Verifikasi Izin Akses
        if (! $user->can('programs.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat program donasi.');
        }

        // 2. Proteksi Anti-IDOR & Isolasi Multi-Tenant
        if (! $user->isSuperAdmin() && (int) $user->organization_id !== (int) $program->organization_id) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk melihat program organisasi lain.');
        }

        // 3. Eager Loading Relasi
        $program->load([
            'category:id,name',
            'organization:id,name,slug,logo_path,phone,email,legal_number,address,city,province',
            'creator:id,name,email',
        ]);
        $program->loadCount(['donations']);

        // Donasi terverifikasi
        $verifiedDonationsCount = $program->donations()
            ->where('status', 'verified')
            ->count();

        $verifiedDonationsTotal = (float) $program->donations()
            ->where('status', 'verified')
            ->whereHas('payment', fn ($p) => $p->where('payment_status', 'verified'))
            ->with('payment')
            ->get()
            ->sum(fn ($d) => (float) ($d->payment->total_amount ?? 0));

        if ($verifiedDonationsTotal == 0) {
            $verifiedDonationsTotal = (float) $program->collected_amount;
        }

        // 4. Daftar riwayat donasi terkini (15 donasi terbaru)
        $donations = $program->donations()
            ->with(['payment', 'items', 'user:id,name'])
            ->latest('id')
            ->take(15)
            ->get();

        // 5. Alokasi dana program
        $allocations = $program->allocations()
            ->with('approver:id,name')
            ->latest('id')
            ->take(10)
            ->get();

        $totalAllocatedAmount = (float) $program->allocations()->sum('allocated_amount');

        // 6. Pengeluaran dana program
        $expenses = $program->expenses()
            ->latest('id')
            ->take(10)
            ->get();

        $totalExpensesAmount = (float) $program->expenses()
            ->where('status', 'approved')
            ->sum('amount');

        return view('admin.programs.show', compact(
            'program',
            'donations',
            'allocations',
            'expenses',
            'verifiedDonationsCount',
            'verifiedDonationsTotal',
            'totalAllocatedAmount',
            'totalExpensesAmount',
            'user'
        ));
    }

    /**
     * Menampilkan formulir pendaftaran program donasi baru.
     */
    public function create(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('programs.create')) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuat program donasi.');
        }

        $categories = DonationCategory::query()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $organizations = $user->isSuperAdmin()
            ? Organization::where('status', 'active')->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('admin.programs.create', compact('categories', 'organizations', 'user'));
    }

    /**
     * Menyimpan program donasi baru ke basis data.
     */
    public function store(CreateDonationProgramRequest $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('programs.create')) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuat program donasi.');
        }

        $validated = $request->validated();
        $validated['is_published'] = $request->boolean('is_published');
        $validated['is_urgent'] = $request->boolean('is_urgent');

        if (! $user->isSuperAdmin()) {
            $validated['organization_id'] = $user->organization_id;
        }

        $program = $this->donationService->createProgram(
            $user,
            $validated,
            $request->file('featured_image')
        );

        $this->auditLogService->log(
            action: 'program_created',
            description: "Pengguna {$user->name} membuat program donasi baru '{$program->title}'.",
            subject: $program,
            properties: [
                'target_amount' => $program->target_amount,
                'is_published' => $program->is_published,
                'is_urgent' => $program->is_urgent,
            ],
            actor: $user,
            request: $request
        );

        return redirect()->route('admin.programs.show', $program)
            ->with('success', 'Program donasi berhasil dibuat dan resmi terdaftar.');
    }

    /**
     * Menampilkan formulir penyuntingan program donasi.
     */
    public function edit(Request $request, DonationProgram $program): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('programs.update')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit program donasi.');
        }

        // Anti-IDOR: Admin Organisasi dilarang mengedit program yayasan lain
        if (! $user->isSuperAdmin() && (int) $user->organization_id !== (int) $program->organization_id) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk mengubah program organisasi lain.');
        }

        $categories = DonationCategory::query()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->orderBy('name')
            ->get();

        return view('admin.programs.edit', compact('program', 'categories', 'user'));
    }

    /**
     * Memperbarui informasi program donasi.
     */
    public function update(UpdateDonationProgramRequest $request, DonationProgram $program): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('programs.update')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit program donasi.');
        }

        // Anti-IDOR
        if (! $user->isSuperAdmin() && (int) $user->organization_id !== (int) $program->organization_id) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk mengubah program organisasi lain.');
        }

        $validated = $request->validated();
        if ($request->has('is_published')) {
            $validated['is_published'] = $request->boolean('is_published');
        }
        if ($request->has('is_urgent')) {
            $validated['is_urgent'] = $request->boolean('is_urgent');
        }

        $updated = $this->donationService->updateProgram(
            $program,
            $validated,
            $request->file('featured_image')
        );

        $this->auditLogService->log(
            action: 'program_updated',
            description: "Pengguna {$user->name} memperbarui data program donasi '{$program->title}'.",
            subject: $updated,
            properties: [
                'updated_fields' => array_keys($validated),
            ],
            actor: $user,
            request: $request
        );

        return redirect()->route('admin.programs.show', $updated)
            ->with('success', 'Data program donasi berhasil diperbarui.');
    }
}

