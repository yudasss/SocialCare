<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assistance\CreateDistributionRequest;
use App\Http\Requests\Assistance\UpdateDistributionStatusRequest;
use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Services\AssistanceDistributionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

class AssistanceDistributionController extends Controller
{
    /**
     * Injeksi dependensi layanan penyaluran bantuan sosial.
     */
    public function __construct(
        protected AssistanceDistributionService $distributionService
    ) {}

    /**
     * Menampilkan daftar penyaluran bantuan sosial (Distributions).
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('distributions.view') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat modul penyaluran bantuan sosial.');
        }

        return view('admin.distributions.index', [
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Menampilkan lembar detail transaksi penyaluran, item barang, dana, dan bukti serah terima.
     */
    public function show(Request $request, AssistanceDistribution $distribution): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('distributions.view') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat rincian penyaluran bantuan ini.');
        }

        // Anti-IDOR Check: Pastikan penyaluran milik organisasi yang sama jika bukan Super Admin
        if (! $user->isSuperAdmin() && (int) $distribution->organization_id !== (int) $user->organization_id) {
            abort(404, 'Data penyaluran bantuan sosial tidak ditemukan pada organisasi Anda.');
        }

        $distribution->load([
            'organization',
            'application.beneficiary.families',
            'application.assistanceType',
            'application.donationProgram',
            'officer',
            'items.donationItem',
            'funds',
        ]);

        return view('admin.distributions.show', [
            'distribution' => $distribution,
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Menampilkan lembar cetak resmi Berita Acara Serah Terima (BAST).
     */
    public function bast(Request $request, AssistanceDistribution $distribution): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('distributions.view') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat atau mencetak Berita Acara Serah Terima (BAST).');
        }

        // Anti-IDOR Check: Pastikan penyaluran milik organisasi yang sama jika bukan Super Admin
        if (! $user->isSuperAdmin() && (int) $distribution->organization_id !== (int) $user->organization_id) {
            abort(404, 'Data Berita Acara Serah Terima tidak ditemukan pada organisasi Anda.');
        }

        $distribution->load([
            'organization',
            'application.beneficiary.families',
            'application.assistanceType',
            'application.donationProgram',
            'officer',
            'items.donationItem',
            'funds',
        ]);

        $totalFunds = (float) $distribution->funds->sum('amount');
        $terbilangDana = $totalFunds > 0 ? self::terbilang($totalFunds) . ' Rupiah' : '-';

        return view('admin.distributions.bast', [
            'distribution' => $distribution,
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
            'totalFunds' => $totalFunds,
            'terbilangDana' => $terbilangDana,
        ]);
    }

    /**
     * Menjadwalkan atau mencatat transaksi penyaluran bantuan baru via web form.
     */
    public function store(CreateDistributionRequest $request, AssistanceApplication $application): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('distributions.create') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuat jadwal penyaluran bantuan.');
        }

        // Anti-IDOR Check
        if (! $user->isSuperAdmin() && (int) $application->organization_id !== (int) $user->organization_id) {
            abort(404, 'Data permohonan bantuan sosial tidak ditemukan.');
        }

        $distribution = $this->distributionService->scheduleOrRecordDistribution(
            $application,
            $user,
            $request->validated(),
            $request->file('handover_proof'),
            $request->file('recipient_signature')
        );

        return redirect()->route('admin.distributions.show', $distribution)
            ->with('success', "Penyaluran bantuan {$distribution->distribution_code} berhasil dibuat.");
    }

    /**
     * Memperbarui status alur penyaluran serta mengunggah dokumentasi bukti serah terima & tanda tangan.
     */
    public function updateStatus(UpdateDistributionStatusRequest $request, AssistanceDistribution $distribution): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('distributions.confirm') && ! $user->can('distributions.proof_upload') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui status penyaluran bantuan.');
        }

        // Anti-IDOR Check
        if (! $user->isSuperAdmin() && (int) $distribution->organization_id !== (int) $user->organization_id) {
            abort(404, 'Data penyaluran bantuan sosial tidak ditemukan.');
        }

        $signatureFile = $request->file('recipient_signature');

        // Dukungan tanda tangan digital langsung via HTML5 Canvas (Base64)
        if (! $signatureFile && $request->filled('recipient_signature_base64')) {
            $base64 = (string) $request->input('recipient_signature_base64');
            if (preg_match('/^data:image\/(\w+);base64,/', $base64, $matches)) {
                $rawImage = substr($base64, strpos($base64, ',') + 1);
                $ext = strtolower($matches[1]);
                $binary = base64_decode($rawImage);
                if ($binary !== false) {
                    $tempFilePath = tempnam(sys_get_temp_dir(), 'sig_') . '.' . $ext;
                    file_put_contents($tempFilePath, $binary);
                    $signatureFile = new UploadedFile(
                        $tempFilePath,
                        "signature_{$distribution->distribution_code}.{$ext}",
                        "image/{$ext}",
                        null,
                        true
                    );
                }
            }
        }

        $this->distributionService->updateDistributionStatus(
            $distribution,
            $user,
            $request->validated(),
            $request->file('handover_proof'),
            $signatureFile
        );

        return redirect()->route('admin.distributions.show', $distribution)
            ->with('success', "Status penyaluran bantuan {$distribution->distribution_code} berhasil diperbarui.");
    }

    /**
     * Konversi angka nominal uang menjadi teks terbilang bahasa Indonesia.
     */
    public static function terbilang(float|int $angka): string
    {
        $angka = abs((int) $angka);
        if ($angka === 0) {
            return 'Nol';
        }

        return trim(self::konversiTerbilang($angka));
    }

    /**
     * Rekursi konversi angka bahasa Indonesia tanpa mencetak sisa nol.
     */
    private static function konversiTerbilang(int $angka): string
    {
        $baca = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

        if ($angka < 12) {
            return ' ' . $baca[$angka];
        }

        if ($angka < 20) {
            return self::konversiTerbilang($angka - 10) . ' Belas';
        }

        if ($angka < 100) {
            $sisa = $angka % 10;
            return self::konversiTerbilang((int) ($angka / 10)) . ' Puluh' . ($sisa > 0 ? self::konversiTerbilang($sisa) : '');
        }

        if ($angka < 200) {
            $sisa = $angka - 100;
            return ' Seratus' . ($sisa > 0 ? self::konversiTerbilang($sisa) : '');
        }

        if ($angka < 1000) {
            $sisa = $angka % 100;
            return self::konversiTerbilang((int) ($angka / 100)) . ' Ratus' . ($sisa > 0 ? self::konversiTerbilang($sisa) : '');
        }

        if ($angka < 2000) {
            $sisa = $angka - 1000;
            return ' Seribu' . ($sisa > 0 ? self::konversiTerbilang($sisa) : '');
        }

        if ($angka < 1000000) {
            $sisa = $angka % 1000;
            return self::konversiTerbilang((int) ($angka / 1000)) . ' Ribu' . ($sisa > 0 ? self::konversiTerbilang($sisa) : '');
        }

        if ($angka < 1000000000) {
            $sisa = $angka % 1000000;
            return self::konversiTerbilang((int) ($angka / 1000000)) . ' Juta' . ($sisa > 0 ? self::konversiTerbilang($sisa) : '');
        }

        if ($angka < 1000000000000) {
            $sisa = $angka % 1000000000;
            return self::konversiTerbilang((int) ($angka / 1000000000)) . ' Miliar' . ($sisa > 0 ? self::konversiTerbilang($sisa) : '');
        }

        return '';
    }
}

