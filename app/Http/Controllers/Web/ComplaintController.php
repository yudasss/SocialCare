<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Organization;
use App\Services\ComplaintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function __construct(
        protected ComplaintService $complaintService
    ) {}

    /**
     * Menampilkan daftar aduan masyarakat dan donatur di panel admin yayasan.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return view('admin.complaints.index', [
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Menampilkan detail satu tiket pengaduan dan form investigasi solusi.
     */
    public function show(Complaint $complaint, Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        // Anti-IDOR Check: Staf yayasan hanya dapat melihat aduan yayasannya
        if (! $user->isSuperAdmin() && $complaint->organization_id && (int) $complaint->organization_id !== (int) $user->organization_id) {
            abort(404, 'Tiket pengaduan tidak ditemukan pada yayasan Anda.');
        }

        return view('admin.complaints.show', [
            'complaint' => $complaint->load(['organization', 'user', 'handler']),
            'user' => $user,
        ]);
    }

    /**
     * Memperbarui status penanganan dan catatan investigasi pengaduan.
     */
    public function updateStatus(Complaint $complaint, Request $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->isSuperAdmin() && $complaint->organization_id && (int) $complaint->organization_id !== (int) $user->organization_id) {
            abort(404, 'Tiket pengaduan tidak ditemukan pada yayasan Anda.');
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:submitted,in_investigation,resolved,rejected'],
            'resolution_notes' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'status.required' => 'Status tindak lanjut wajib dipilih.',
            'resolution_notes.required' => 'Catatan investigasi / solusi wajib dicantumkan.',
            'resolution_notes.min' => 'Catatan solusi minimal 5 karakter.',
        ]);

        $this->complaintService->updateStatus(
            $complaint,
            $validated['status'],
            $validated['resolution_notes'],
            $user
        );

        return redirect()->route('admin.complaints.show', $complaint)
            ->with('success', "Status pengaduan [{$complaint->ticket_code}] berhasil diperbarui menjadi " . ucfirst($validated['status']));
    }

    // ==========================================
    // RUTE PUBLIK: Form Aduan & Pelacakan Tiket
    // ==========================================

    /**
     * Menampilkan formulir aduan publik / donatur / mustahik.
     */
    public function publicCreate(Request $request): View
    {
        $organizations = Organization::where('status', 'active')->orderBy('name')->get();

        return view('public.complaints.create', [
            'organizations' => $organizations,
            'user' => $request->user(),
        ]);
    }

    /**
     * Memproses pengiriman aduan publik / donatur / mustahik.
     */
    public function publicStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'organization_id' => ['nullable', 'exists:organizations,id'],
            'reporter_name' => ['required', 'string', 'max:150'],
            'reporter_email' => ['required', 'email', 'max:150'],
            'reporter_phone' => ['nullable', 'string', 'max:30'],
            'category' => ['required', 'string', 'in:donation_issue,distribution_fraud,service_quality,transparency,technical,other'],
            'subject' => ['required', 'string', 'min:5', 'max:255'],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'reporter_name.required' => 'Nama lengkap pelapor wajib diisi.',
            'reporter_email.required' => 'Alamat email aktif wajib diisi.',
            'reporter_email.email' => 'Format alamat email tidak valid.',
            'category.required' => 'Kategori pengaduan wajib dipilih.',
            'subject.required' => 'Judul / subjek aduan wajib diisi.',
            'description.required' => 'Uraian kronologi kejadian wajib diisi.',
            'description.min' => 'Uraian kronologi kejadian minimal 10 karakter.',
        ]);

        $complaint = $this->complaintService->createComplaint(
            $validated,
            $request->user(),
            $request->file('attachment')
        );

        return redirect()->route('public.complaints.track', [
            'ticket_code' => $complaint->ticket_code,
            'email' => $complaint->reporter_email,
        ])->with('success', "Laporan pengaduan Anda berhasil dikirim dengan Nomor Tiket: {$complaint->ticket_code}. Silakan simpan nomor tiket ini untuk melacak perkembangan tindak lanjut.");
    }

    /**
     * Halaman pelacakan status tiket pengaduan publik dengan kode tiket & email.
     */
    public function publicTrack(Request $request): View
    {
        $complaint = null;
        $ticketCode = $request->query('ticket_code');
        $email = $request->query('email');

        if ($ticketCode && $email) {
            $complaint = $this->complaintService->trackTicket($ticketCode, $email);
        }

        return view('public.complaints.track', [
            'complaint' => $complaint,
            'ticketCode' => $ticketCode,
            'email' => $email,
            'searched' => ! empty($ticketCode) && ! empty($email),
        ]);
    }
}

