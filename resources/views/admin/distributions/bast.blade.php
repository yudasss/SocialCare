<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BAST - {{ $distribution->distribution_code }} - {{ $distribution->application?->beneficiary?->full_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background-color: #ffffff !important;
                color: #000000 !important;
                font-family: 'Times New Roman', Times, serif;
                font-size: 11pt;
                line-height: 1.4;
                margin: 0;
                padding: 0;
            }
            .page-container {
                border: none !important;
                box-shadow: none !important;
                margin: 0 !important;
                padding: 10mm 15mm !important;
                width: 100% !important;
                max-width: 100% !important;
            }
            .page-break {
                page-break-before: always;
            }
            @page {
                size: A4 portrait;
                margin: 12mm 15mm 12mm 15mm;
            }
            a {
                text-decoration: none !important;
                color: #000000 !important;
            }
        }

        @media screen {
            body {
                background-color: #f1f5f9;
                font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            }
            .page-container {
                max-width: 210mm;
                min-height: 297mm;
                background: #ffffff;
                box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
                margin: 24px auto;
                padding: 20mm;
                box-sizing: border-box;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
            }
        }
    </style>
</head>
<body class="text-slate-900 antialiased">

    <!-- Top Action Bar (Hanya tampil di layar browser, tersembunyi saat dicetak) -->
    <header class="no-print sticky top-0 z-50 bg-slate-900 text-white shadow-md border-b border-slate-800">
        <div class="max-w-6xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center space-x-3">
                <a href="{{ route('admin.distributions.show', $distribution) }}"
                   class="inline-flex items-center space-x-1.5 px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white rounded-xl text-xs font-bold transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>Kembali ke Detail</span>
                </a>
                <div>
                    <h1 class="text-sm font-bold text-white leading-tight">Berita Acara Serah Terima (BAST)</h1>
                    <p class="text-[11px] text-slate-400 font-mono">{{ $distribution->distribution_code }} &bull; {{ $distribution->application?->beneficiary?->full_name }}</p>
                </div>
            </div>

            <div class="flex items-center space-x-2">
                <span class="text-xs px-2.5 py-1 rounded-full font-bold uppercase tracking-wider
                    @if ($distribution->status === 'completed') bg-emerald-500/20 text-emerald-300 border border-emerald-500/30
                    @elseif ($distribution->status === 'in_transit') bg-blue-500/20 text-blue-300 border border-blue-500/30
                    @elseif ($distribution->status === 'planned') bg-amber-500/20 text-amber-300 border border-amber-500/30
                    @else bg-rose-500/20 text-rose-300 border border-rose-500/30
                    @endif">
                    {{ ucfirst($distribution->status) }}
                </span>

                <button type="button"
                        onclick="window.print()"
                        class="inline-flex items-center space-x-2 px-4 py-2 bg-brand-600 hover:bg-brand-500 text-white rounded-xl text-xs font-bold shadow-md hover:shadow-lg transition-all cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Cetak Dokumen BAST (Print / PDF)</span>
                </button>
            </div>
        </div>
    </header>

    <!-- Halaman Dokumen Fisik BAST -->
    <main class="page-container">
        <!-- 1. KOP SURAT RESMI LEMBAGA PENYALUR -->
        <div class="flex items-center justify-between pb-3 border-b-4 border-slate-900 mb-1">
            <div class="flex items-center space-x-4">
                @if ($distribution->organization?->logo_url)
                    <img src="{{ $distribution->organization->logo_url }}" alt="Logo Lembaga" class="w-16 h-16 object-contain shrink-0">
                @else
                    <div class="w-16 h-16 bg-slate-900 text-white font-serif font-black text-2xl flex items-center justify-center shrink-0 rounded-lg">
                        {{ strtoupper(substr($distribution->organization?->name ?? 'SC', 0, 2)) }}
                    </div>
                @endif
                <div>
                    <h2 class="text-base sm:text-lg font-serif font-bold uppercase tracking-wider text-slate-950">
                        {{ $distribution->organization?->name ?? 'LEMBAGA SOSIAL PEDULI UMAT' }}
                    </h2>
                    @if ($distribution->organization?->legal_number)
                        <p class="text-xs font-serif text-slate-700">
                            Legalitas Kemenkumham / Izin Operasional: <span class="font-semibold">{{ $distribution->organization->legal_number }}</span>
                        </p>
                    @endif
                    <p class="text-[11px] font-serif text-slate-600 mt-0.5 leading-snug">
                        {{ $distribution->organization?->address ?? 'Sekretariat Utama Lembaga Sosial' }}
                        @if ($distribution->organization?->city) , {{ $distribution->organization->city }} @endif
                        @if ($distribution->organization?->province) , {{ $distribution->organization->province }} @endif
                        @if ($distribution->organization?->postal_code) {{ $distribution->organization->postal_code }} @endif
                    </p>
                    <p class="text-[11px] font-serif text-slate-600">
                        Telp: {{ $distribution->organization?->phone ?? '-' }} &bull; Email: {{ $distribution->organization?->email ?? '-' }}
                    </p>
                </div>
            </div>
        </div>
        <!-- Garis tipis pembatas ganda kop surat -->
        <div class="border-b border-slate-900 mb-6"></div>

        <!-- 2. JUDUL DOKUMEN & NOMOR REGISTRASI RESMI -->
        <div class="text-center mb-6">
            <h3 class="text-sm sm:text-base font-serif font-black uppercase tracking-wider underline decoration-2 underline-offset-4 text-slate-950">
                BERITA ACARA SERAH TERIMA (BAST) BANTUAN SOSIAL
            </h3>
            <p class="text-xs font-serif text-slate-800 mt-1 font-semibold">
                Nomor: BAST/{{ $distribution->distribution_date ? $distribution->distribution_date->format('Y/m') : date('Y/m') }}/{{ $distribution->distribution_code }}
            </p>
        </div>

        <!-- 3. PREAMBLE & IDENTITAS PARA PIHAK -->
        <div class="space-y-4 text-xs font-serif text-slate-900 text-justify leading-relaxed">
            <p>
                Pada hari ini, <strong>{{ $distribution->distribution_date ? $distribution->distribution_date->translatedFormat('l') : 'Hari ini' }}</strong>,
                tanggal <strong>{{ $distribution->distribution_date ? $distribution->distribution_date->translatedFormat('d F Y') : date('d F Y') }}</strong>,
                bertempat di <strong>{{ $distribution->application?->beneficiary?->city ?? 'Domisili Penerima Manfaat' }}</strong>,
                telah dilakukan serah terima bantuan sosial kemanusiaan oleh dan antara para pihak:
            </p>

            <!-- PIHAK PERTAMA -->
            <div class="pl-4 border-l-2 border-slate-300 space-y-1">
                <table class="w-full text-xs font-serif">
                    <tr>
                        <td class="w-32 py-0.5 text-slate-600">Nama Petugas</td>
                        <td class="w-3 py-0.5 text-center">:</td>
                        <td class="py-0.5 font-bold text-slate-950">{{ $distribution->officer?->name ?? 'Petugas Penyalur Lapangan' }}</td>
                    </tr>
                    <tr>
                        <td class="py-0.5 text-slate-600">Jabatan</td>
                        <td class="py-0.5 text-center">:</td>
                        <td class="py-0.5">Petugas Penyalur / Koordinator Distribusi Lapangan</td>
                    </tr>
                    <tr>
                        <td class="py-0.5 text-slate-600">Lembaga / Organisasi</td>
                        <td class="py-0.5 text-center">:</td>
                        <td class="py-0.5 font-semibold">{{ $distribution->organization?->name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="py-0.5 text-slate-600 align-top">Alamat Lembaga</td>
                        <td class="py-0.5 text-center align-top">:</td>
                        <td class="py-0.5">{{ $distribution->organization?->address ?? '-' }}</td>
                    </tr>
                </table>
                <p class="text-[11px] text-slate-700 italic pt-0.5">
                    Bertindak untuk dan atas nama lembaga penyalur, selanjutnya disebut sebagai <strong>PIHAK PERTAMA</strong>.
                </p>
            </div>

            <!-- PIHAK KEDUA -->
            <div class="pl-4 border-l-2 border-slate-300 space-y-1">
                <table class="w-full text-xs font-serif">
                    <tr>
                        <td class="w-32 py-0.5 text-slate-600">Nama Penerima</td>
                        <td class="w-3 py-0.5 text-center">:</td>
                        <td class="py-0.5 font-bold text-slate-950">{{ $distribution->application?->beneficiary?->full_name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="py-0.5 text-slate-600">NIK (KTP)</td>
                        <td class="py-0.5 text-center">:</td>
                        <td class="py-0.5 font-mono font-semibold text-slate-900">{{ $distribution->application?->beneficiary?->nik ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="py-0.5 text-slate-600">Nomor Kartu Keluarga</td>
                        <td class="py-0.5 text-center">:</td>
                        <td class="py-0.5 font-mono text-slate-800">{{ $distribution->application?->beneficiary?->family_card_number ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="py-0.5 text-slate-600 align-top">Alamat Lengkap</td>
                        <td class="py-0.5 text-center align-top">:</td>
                        <td class="py-0.5 leading-snug">
                            {{ $distribution->application?->beneficiary?->address ?? '-' }}
                            @if ($distribution->application?->beneficiary?->rt_rw) (RT/RW: {{ $distribution->application->beneficiary->rt_rw }}) @endif
                            @if ($distribution->application?->beneficiary?->village) , Kel. {{ $distribution->application->beneficiary->village }} @endif
                            @if ($distribution->application?->beneficiary?->district) , Kec. {{ $distribution->application->beneficiary->district }} @endif
                            @if ($distribution->application?->beneficiary?->city) , {{ $distribution->application->beneficiary->city }} @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="py-0.5 text-slate-600">No. Telepon / WhatsApp</td>
                        <td class="py-0.5 text-center">:</td>
                        <td class="py-0.5">{{ $distribution->application?->beneficiary?->phone_number ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="py-0.5 text-slate-600">Program Penyaluran</td>
                        <td class="py-0.5 text-center">:</td>
                        <td class="py-0.5 font-semibold text-slate-950">
                            {{ $distribution->application?->donationProgram?->title ?? $distribution->application?->donationProgram?->name ?? 'Program Bantuan Sosial Kemasyarakatan' }}
                            <span class="text-slate-500 font-mono text-[11px]">({{ $distribution->application?->application_code }})</span>
                        </td>
                    </tr>
                </table>
                <p class="text-[11px] text-slate-700 italic pt-0.5">
                    Bertindak selaku penerima manfaat / mustahik, selanjutnya disebut sebagai <strong>PIHAK KEDUA</strong>.
                </p>
            </div>

            <!-- KLAUSUL SERAH TERIMA -->
            <p>
                Kedua belah pihak bersepakat bahwa <strong>PIHAK PERTAMA</strong> telah menyerahkan bantuan sosial dari program kemanusiaan tersebut di atas kepada <strong>PIHAK KEDUA</strong>, dan <strong>PIHAK KEDUA</strong> menyatakan telah menerima bantuan tersebut secara langsung, utuh, tanpa perantara, dalam kondisi baik, dan <strong>tanpa dipungut biaya apapun (gratis 100%)</strong>, dengan rincian serah terima sebagai berikut:
            </p>
        </div>

        <!-- 4. RINCIAN BANTUAN YANG DISERAHKAN -->
        <div class="mt-4 space-y-4">
            <!-- Rincian Item Barang Logistik -->
            @if ($distribution->items->isNotEmpty())
                <div>
                    <h4 class="text-xs font-serif font-bold uppercase tracking-wider text-slate-950 mb-1.5">
                        A. Rincian Paket Bantuan Logistik / Barang:
                    </h4>
                    <table class="w-full text-xs font-serif border-collapse border border-slate-900">
                        <thead>
                            <tr class="bg-slate-100 border-b border-slate-900 font-bold text-center">
                                <th class="border border-slate-900 py-1.5 px-2 w-10">No</th>
                                <th class="border border-slate-900 py-1.5 px-3 text-left">Nama Barang / Paket Bantuan</th>
                                <th class="border border-slate-900 py-1.5 px-3 w-24 text-right">Kuantitas</th>
                                <th class="border border-slate-900 py-1.5 px-3 w-20 text-center">Satuan</th>
                                <th class="border border-slate-900 py-1.5 px-3 w-32 text-center">Kondisi Fisik</th>
                                <th class="border border-slate-900 py-1.5 px-3 text-left">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($distribution->items as $index => $item)
                                <tr>
                                    <td class="border border-slate-900 py-1.5 px-2 text-center">{{ $index + 1 }}</td>
                                    <td class="border border-slate-900 py-1.5 px-3 font-semibold">{{ $item->item_name }}</td>
                                    <td class="border border-slate-900 py-1.5 px-3 text-right font-bold">{{ number_format((float) $item->quantity, 0) }}</td>
                                    <td class="border border-slate-900 py-1.5 px-3 text-center">{{ $item->unit }}</td>
                                    <td class="border border-slate-900 py-1.5 px-3 text-center text-emerald-800 font-semibold">Baik & Utuh</td>
                                    <td class="border border-slate-900 py-1.5 px-3 text-slate-600">{{ $item->notes ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <!-- Rincian Dana Tunai / Bantuan Finansial -->
            @if ($distribution->funds->isNotEmpty())
                <div>
                    <h4 class="text-xs font-serif font-bold uppercase tracking-wider text-slate-950 mb-1.5">
                        {{ $distribution->items->isNotEmpty() ? 'B.' : 'A.' }} Rincian Pencairan Dana Bantuan Finansial:
                    </h4>
                    <table class="w-full text-xs font-serif border-collapse border border-slate-900">
                        <thead>
                            <tr class="bg-slate-100 border-b border-slate-900 font-bold text-center">
                                <th class="border border-slate-900 py-1.5 px-2 w-10">No</th>
                                <th class="border border-slate-900 py-1.5 px-3 text-right w-36">Nominal (Rp)</th>
                                <th class="border border-slate-900 py-1.5 px-3 text-left">Terbilang</th>
                                <th class="border border-slate-900 py-1.5 px-3 w-32 text-center">Metode Serah Terima</th>
                                <th class="border border-slate-900 py-1.5 px-3 text-left">No. Referensi / Bank</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($distribution->funds as $index => $fund)
                                <tr>
                                    <td class="border border-slate-900 py-1.5 px-2 text-center">{{ $index + 1 }}</td>
                                    <td class="border border-slate-900 py-1.5 px-3 text-right font-bold">
                                        Rp {{ number_format((float) $fund->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="border border-slate-900 py-1.5 px-3 italic">
                                        {{ \App\Http\Controllers\Web\AssistanceDistributionController::terbilang((float) $fund->amount) }} Rupiah
                                    </td>
                                    <td class="border border-slate-900 py-1.5 px-3 text-center font-semibold capitalize">
                                        {{ $fund->payment_method === 'cash' ? 'Tunai Langsung' : 'Transfer Bank' }}
                                    </td>
                                    <td class="border border-slate-900 py-1.5 px-3 font-mono text-slate-700">
                                        {{ $fund->disbursement_reference ?? '-' }}
                                    </td>
                                </tr>
                            @endforeach
                            <tr class="bg-slate-50 font-bold">
                                <td colspan="2" class="border border-slate-900 py-1.5 px-3 text-right">
                                    Total: Rp {{ number_format($totalFunds, 0, ',', '.') }}
                                </td>
                                <td colspan="3" class="border border-slate-900 py-1.5 px-3 italic">
                                    {{ $terbilangDana }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($distribution->notes)
                <div class="text-xs font-serif bg-slate-50 p-2.5 border border-slate-300 rounded">
                    <span class="font-bold text-slate-800">Catatan Khusus Lapangan:</span>
                    <p class="italic text-slate-700 mt-0.5">"{{ $distribution->notes }}"</p>
                </div>
            @endif
        </div>

        <!-- 5. KLAUSUL PENUTUP -->
        <div class="mt-4 text-xs font-serif text-slate-900 text-justify leading-relaxed">
            <p>
                Demikian Berita Acara Serah Terima (BAST) ini dibuat dan ditandatangani oleh kedua belah pihak dengan penuh kesadaran dan tanggung jawab tanpa paksaan dari pihak manapun, untuk dipergunakan sebagaimana mestinya dan sebagai bukti pertanggungjawaban resmi penyaluran bantuan sosial.
            </p>
        </div>

        <!-- 6. LEMBAR PENGESAHAN & TANDA TANGAN 3 PIHAK -->
        <div class="mt-8 pt-4 border-t border-slate-300">
            <div class="text-right text-xs font-serif text-slate-900 mb-4">
                {{ $distribution->application?->beneficiary?->city ?? 'Tempat Penyerahan' }}, {{ $distribution->distribution_date ? $distribution->distribution_date->translatedFormat('d F Y') : date('d F Y') }}
            </div>

            <div class="grid grid-cols-3 gap-4 text-center text-xs font-serif">
                <!-- Kolom Pihak Kedua (Penerima Manfaat) -->
                <div class="flex flex-col justify-between h-40">
                    <div>
                        <p class="font-bold text-slate-900 uppercase">PIHAK KEDUA</p>
                        <p class="text-slate-600 text-[11px]">Penerima Manfaat / Mustahik</p>
                    </div>

                    <div class="my-auto flex items-center justify-center min-h-[70px]">
                        @if ($distribution->recipient_signature_url)
                            <img src="{{ $distribution->recipient_signature_url }}"
                                 alt="Tanda Tangan Penerima"
                                 class="max-h-16 max-w-[150px] object-contain">
                        @else
                            <div class="border-b border-dotted border-slate-400 w-36 h-12 flex items-end justify-center text-[10px] text-slate-400 italic">
                                (Tanda Tangan / Cap Jempol)
                            </div>
                        @endif
                    </div>

                    <div>
                        <p class="font-bold underline text-slate-950">{{ $distribution->application?->beneficiary?->full_name ?? '....................................' }}</p>
                        <p class="text-[10px] font-mono text-slate-600">NIK: {{ $distribution->application?->beneficiary?->nik ?? '-' }}</p>
                    </div>
                </div>

                <!-- Kolom Mengetahui (Pimpinan / Aparat Setempat) -->
                <div class="flex flex-col justify-between h-40">
                    <div>
                        <p class="font-bold text-slate-900 uppercase">MENGETAHUI</p>
                        <p class="text-slate-600 text-[11px]">Pimpinan Lembaga / Aparat Wilayah</p>
                    </div>

                    <div class="my-auto flex items-center justify-center min-h-[70px]">
                        <div class="w-20 h-16 border border-dashed border-slate-300 rounded flex items-center justify-center text-[10px] text-slate-400 italic">
                            Cap / Stempel
                        </div>
                    </div>

                    <div>
                        <p class="font-bold underline text-slate-950">( ........................................ )</p>
                        <p class="text-[10px] text-slate-600">{{ $distribution->organization?->name ?? 'Lembaga Pengelola' }}</p>
                    </div>
                </div>

                <!-- Kolom Pihak Pertama (Petugas Penyalur) -->
                <div class="flex flex-col justify-between h-40">
                    <div>
                        <p class="font-bold text-slate-900 uppercase">PIHAK PERTAMA</p>
                        <p class="text-slate-600 text-[11px]">Petugas Penyalur Bantuan</p>
                    </div>

                    <div class="my-auto flex items-center justify-center min-h-[70px]">
                        <div class="border-b border-dotted border-slate-400 w-36 h-12 flex items-end justify-center text-[10px] text-slate-400 italic">
                            (Tanda Tangan Petugas)
                        </div>
                    </div>

                    <div>
                        <p class="font-bold underline text-slate-950">{{ $distribution->officer?->name ?? '....................................' }}</p>
                        <p class="text-[10px] text-slate-600">ID Petugas: #{{ $distribution->officer_id ?? '-' }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 7. LAMPIRAN FOTO DOKUMENTASI SERAH TERIMA LAPANGAN -->
        @if ($distribution->handover_proof_url)
            <div class="mt-8 pt-6 border-t-2 border-dashed border-slate-300 page-break">
                <div class="text-center mb-4">
                    <h4 class="text-xs font-serif font-bold uppercase tracking-wider text-slate-950">
                        LAMPIRAN DOKUMENTASI FOTO SERAH TERIMA LAPANGAN
                    </h4>
                    <p class="text-[11px] font-serif text-slate-600">
                        Bukti fisik penyerahan bantuan secara langsung di lokasi penerima manfaat.
                    </p>
                </div>

                <div class="max-w-md mx-auto bg-slate-50 border border-slate-300 rounded-lg p-3 text-center">
                    <img src="{{ $distribution->handover_proof_url }}"
                         alt="Foto Dokumentasi Serah Terima"
                         class="max-h-72 w-auto mx-auto object-cover rounded shadow-xs mb-2">
                    <p class="text-[10px] font-mono text-slate-600">
                        Waktu Penyaluran: {{ $distribution->distribution_date ? $distribution->distribution_date->translatedFormat('d F Y') : '-' }} &bull; Kanal: {{ strtoupper($distribution->channel) }}
                    </p>
                </div>
            </div>
        @endif
    </main>

</body>
</html>
