<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Akuntabilitas - {{ $organization->name }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 20mm;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 20px;
        }

        .no-print {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 12px 18px;
            margin-bottom: 25px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: sans-serif;
            font-size: 13px;
        }

        .btn-print {
            background: #0284c7;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-print:hover {
            background: #0369a1;
        }

        .kop-surat {
            border-bottom: 3px double #000;
            padding-bottom: 12px;
            margin-bottom: 20px;
            text-align: center;
        }

        .kop-surat h1 {
            font-size: 16pt;
            font-weight: bold;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .kop-surat h2 {
            font-size: 12pt;
            font-weight: normal;
            margin: 4px 0;
        }

        .kop-surat p {
            font-size: 9.5pt;
            margin: 0;
            color: #333;
        }

        .report-title {
            text-align: center;
            margin-bottom: 20px;
        }

        .report-title h3 {
            font-size: 13pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 0 0 5px 0;
            text-transform: uppercase;
        }

        .report-title p {
            font-size: 10pt;
            margin: 0;
            color: #444;
        }

        .meta-table {
            width: 100%;
            margin-bottom: 18px;
            font-size: 10pt;
            border-collapse: collapse;
        }

        .meta-table td {
            padding: 2px 4px;
        }

        .section-title {
            font-size: 11pt;
            font-weight: bold;
            margin: 16px 0 6px 0;
            text-transform: uppercase;
            border-bottom: 1px solid #000;
            padding-bottom: 2px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            font-size: 9.5pt;
        }

        .data-table th, .data-table td {
            border: 1px solid #333;
            padding: 5px 8px;
        }

        .data-table th {
            background-color: #f2f2f2;
            text-align: left;
            font-weight: bold;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .font-bold {
            font-weight: bold;
        }

        .signature-section {
            margin-top: 40px;
            width: 100%;
            page-break-inside: avoid;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10pt;
            text-align: center;
        }

        .signature-table td {
            padding: 0 10px;
            vertical-align: top;
            width: 33.33%;
        }

        .signature-space {
            height: 65px;
        }

        .signature-name {
            font-weight: bold;
            text-decoration: underline;
        }

        @media print {
            body {
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <div>
            <strong>Mode Cetak Laporan Akuntabilitas Resmi</strong> — Pastikan pengaturan cetak browser pada ukuran A4 dengan opsi <em>Background graphics</em> aktif.
        </div>
        <button class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <!-- KOP SURAT ORGANISASI -->
    <div class="kop-surat">
        <h1>{{ $organization->name }}</h1>
        <h2>LEMBAGA PENGELOLA SOSIAL, ZAKAT &amp; WAKAF TERDAFTAR</h2>
        <p>{{ $organization->address ?? 'Alamat Terdaftar' }}, {{ $organization->city ?? 'Indonesia' }} &bull; Kontak: {{ $organization->phone_number ?? '-' }} &bull; Email: {{ $organization->email }}</p>
    </div>

    <!-- JUDUL LAPORAN -->
    <div class="report-title">
        <h3>LAPORAN AKUNTABILITAS &amp; TRANSPARANSI KEUANGAN PUBLIK</h3>
        <p>
            Periode: 
            <strong>
                {{ !empty($filters['date_from']) ? date('d/m/Y', strtotime($filters['date_from'])) : 'Awal' }}
                s.d. 
                {{ !empty($filters['date_to']) ? date('d/m/Y', strtotime($filters['date_to'])) : date('d/m/Y') }}
            </strong>
            @if ($selectedProgram)
                &bull; Program: <strong>{{ $selectedProgram->title }}</strong>
            @endif
        </p>
    </div>

    <!-- METADATA LAPORAN -->
    <table class="meta-table">
        <tr>
            <td style="width: 20%;">Nomor Dokumen</td>
            <td style="width: 2%;">:</td>
            <td style="width: 38%; font-family: monospace; font-weight: bold;">LAK-{{ date('Ymd') }}-{{ strtoupper(substr(md5($organization->id . time()), 0, 5)) }}</td>
            <td style="width: 18%;">Tanggal Cetak</td>
            <td style="width: 2%;">:</td>
            <td style="width: 20%;">{{ date('d F Y, H:i') }} WIB</td>
        </tr>
        <tr>
            <td>Dicetak Oleh</td>
            <td>:</td>
            <td>{{ $user->name }} ({{ $user->getRoleNames()->first() ?? 'Staff' }})</td>
            <td>Sifat Dokumen</td>
            <td>:</td>
            <td>Akuntabilitas Publik Terbuka</td>
        </tr>
    </table>

    <!-- 1. RINGKASAN PENGHIMPUNAN DONASI -->
    <div class="section-title">1. Ringkasan Penghimpunan Donasi (Inflow)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Uraian Komponen Penerimaan</th>
                <th class="text-center">Kuantitas / Transaksi</th>
                <th class="text-right">Nominal Realisasi (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Donasi Uang Masuk Terverifikasi</td>
                <td class="text-center">{{ $donationReport['summary']['total_donations'] ?? 0 }} transaksi</td>
                <td class="text-right font-bold">Rp {{ number_format((float) ($donationReport['summary']['verified_money_total'] ?? 0), 2, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Donasi Barang &amp; Logistik Terverifikasi</td>
                <td class="text-center">{{ $donationReport['summary']['verified_goods_total'] ?? 0 }} paket barang</td>
                <td class="text-right italic">Tercatat di Gudang Logistik</td>
            </tr>
            <tr>
                <td>Jumlah Partisipasi Donatur Aktif</td>
                <td class="text-center">{{ $donationReport['summary']['unique_donors_count'] ?? 0 }} donatur unik</td>
                <td class="text-right">-</td>
            </tr>
        </tbody>
    </table>

    <!-- 2. RINGKASAN PENYALURAN BANTUAN SOSIAL -->
    <div class="section-title">2. Ringkasan Penyaluran Bantuan Sosial (Outflow Manfaat)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Uraian Penyaluran</th>
                <th class="text-center">Penerima Manfaat / Volume</th>
                <th class="text-right">Total Dana Tersalurkan (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Bantuan Dana Tunai &amp; Santunan</td>
                <td class="text-center">{{ $distributionReport['summary']['beneficiaries_served_count'] ?? 0 }} mustahik terlayani</td>
                <td class="text-right font-bold">Rp {{ number_format((float) ($distributionReport['summary']['total_funds_disbursed'] ?? 0), 2, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Distribusi Paket Logistik &amp; Sembako</td>
                <td class="text-center">{{ $distributionReport['summary']['total_items_count'] ?? 0 }} item terserahterimakan</td>
                <td class="text-right italic">BAST Terlampir Lengkap</td>
            </tr>
            <tr>
                <td>Total Kegiatan Penyaluran Lapangan</td>
                <td class="text-center">{{ $distributionReport['summary']['total_distributions'] ?? 0 }} kegiatan</td>
                <td class="text-right">-</td>
            </tr>
        </tbody>
    </table>

    <!-- 3. RINGKASAN BEBAN OPERASIONAL YAYASAN -->
    <div class="section-title">3. Ringkasan Pengeluaran Operasional &amp; Beban Kas</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Uraian Beban Operasional</th>
                <th class="text-center">Dokumen Kwitansi</th>
                <th class="text-right">Nominal Realisasi (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Pengeluaran Operasional Disetujui (Debit Kas)</td>
                <td class="text-center">{{ $expenseReport['summary']['expense_count'] ?? 0 }} bukti nota</td>
                <td class="text-right font-bold">Rp {{ number_format((float) ($expenseReport['summary']['approved_expense_amount'] ?? 0), 2, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <!-- 4. POSISI BUKU KAS & ARUS KAS -->
    <div class="section-title">4. Rekapitulasi Arus Kas Besar (Cash Flow Position)</div>
    <table class="data-table">
        <tr>
            <td style="width: 60%;">Saldo Awal Kas Organisasi</td>
            <td class="text-right font-bold" style="width: 40%;">Rp {{ number_format((float) ($cashFlowReport['summary']['opening_balance'] ?? 0), 2, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Total Kas Masuk (Kredit Donasi)</td>
            <td class="text-right font-bold">Rp {{ number_format((float) ($cashFlowReport['summary']['total_credit'] ?? 0), 2, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Total Kas Keluar (Debit Beban &amp; Penyaluran)</td>
            <td class="text-right font-bold" style="color: #990000;">- Rp {{ number_format((float) ($cashFlowReport['summary']['total_debit'] ?? 0), 2, ',', '.') }}</td>
        </tr>
        <tr style="background-color: #f2f2f2;">
            <td class="font-bold">Saldo Akhir Kas Organisasi (Closing Balance)</td>
            <td class="text-right font-bold" style="font-size: 11pt;">Rp {{ number_format((float) ($cashFlowReport['summary']['closing_balance'] ?? 0), 2, ',', '.') }}</td>
        </tr>
    </table>

    <!-- LEMBAR PENGESAHAN / TANDA TANGAN -->
    <div class="signature-section">
        <p style="text-align: right; margin-bottom: 15px;">{{ $organization->city ?? 'Jakarta' }}, {{ date('d F Y') }}</p>
        <table class="signature-table">
            <tr>
                <td>
                    Mengetahui,<br>
                    <strong>Ketua / Pimpinan Yayasan</strong>
                    <div class="signature-space"></div>
                    <div class="signature-name">( _________________________ )</div>
                </td>
                <td>
                    Disusun Oleh,<br>
                    <strong>Bendahara / Staf Keuangan</strong>
                    <div class="signature-space"></div>
                    <div class="signature-name">( {{ $user->name }} )</div>
                </td>
                <td>
                    Diperiksa &amp; Diverifikasi,<br>
                    <strong>Auditor Internal / Pengawas</strong>
                    <div class="signature-space"></div>
                    <div class="signature-name">( _________________________ )</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>

