# SocialCare REST API Reference & Documentation (v2.1.0)

Selamat datang di dokumentasi resmi **SocialCare REST API** (Enterprise Donation & Social Assistance Management SaaS Platform). Dokumen ini mencakup panduan integrasi, spesifikasi respon standar, sistem autentikasi Sanctum, otorisasi role Spatie & Separation of Duties (SoD), pembatasan laju (_rate limiting_), serta katalog komprehensif seluruh modul endpoint backend.

---

## 1. Arsitektur & Informasi Dasar

- **Base URL:** `http://127.0.0.1:8000/api/v1` (Lokal) atau `https://api.socialcare.org/api/v1` (Produksi)
- **Format Payload:** `application/json` (Kecuali multipart form-data untuk upload berkas/bukti)
- **Encoding Standar:** UTF-8
- **Autentikasi:** HTTP Bearer Token via **Laravel Sanctum** (`Authorization: Bearer <token>`)
- **Multi-Tenant Header:** Otomatis diisolasi melalui relasi token pengguna ke `organization_id`. Super Admin Platform dapat menyertakan query parameter `?organization_id={id}` untuk beralih konteks yayasan.
- **Arsitektur Pengguna & 10 Role Resmi Sistem:**
    1. `Super Admin Platform` — Pengelola tertinggi platform SaaS lintas seluruh organisasi yayasan.
    2. `Admin Organisasi` — Pengelola penuh operasional dan data organisasi yayasannya.
    3. `Finance / Bendahara` — Mengelola kas, pengeluaran operasional, verifikasi pembayaran donasi, dan rekonsiliasi.
    4. `Verifikator Donasi` — Khusus memvalidasi bukti pembayaran donasi uang dan penerimaan donasi barang.
    5. `Manajer Program` — Mengawasi target dan publikasi program penggalangan dana.
    6. `Petugas Sosial` — Melakukan verifikasi mustahik, survei lapangan, dan penyaluran bansos.
    7. `Auditor` — Hak baca (_strictly read-only_) terhadap keuangan, laporan, donasi, dan jejak audit (Audit Trail).
    8. `Relawan` — Membantu kegiatan lapangan dan konfirmasi penyerahan bansos.
    9. `Donatur` — Memberikan donasi uang/barang, melihat riwayat, dan mengunduh kuitansi resmi.
    10. `Penerima Bantuan (Mustahik)` — Mengajukan permohonan bansos, memantau status, dan mengunggah dokumen.
    11. `Public Visitor` — Pengunjung publik tanpa login yang dapat melihat katalog program donasi dan transparansi publik.

---

## 2. Struktur Respon Standar (API Response Envelope)

Seluruh endpoint SocialCare mengembalikan struktur JSON konsisten:

### A. Respon Sukses (HTTP 200 / 201)

```json
{
  "success": true,
  "message": "Operasi berhasil dijalankan.",
  "data": { ... },
  "meta": {
    "current_page": 1,
    "last_page": 5,
    "per_page": 15,
    "total": 68,
    "has_more_pages": true
  }
}
```

### B. Respon Validasi Input Gagal (HTTP 422 Unprocessable Content)

```json
{
    "success": false,
    "message": "Validasi gagal, silakan periksa data input Anda.",
    "errors": {
        "title": ["Judul program donasi wajib diisi."],
        "target_amount": ["Target donasi minimal Rp 100.000."]
    }
}
```

### C. Respon Autentikasi Gagal (HTTP 401 Unauthorized)

```json
{
    "success": false,
    "message": "Sesi login tidak valid atau token otentikasi belum disertakan.",
    "errors": null
}
```

### D. Respon Hak Akses Ditolak (HTTP 403 Forbidden / Separation of Duties)

```json
{
    "success": false,
    "message": "Anda tidak memiliki izin/hak akses yang sesuai untuk tindakan ini.",
    "errors": null
}
```

### E. Respon Sumber Daya Tidak Ditemukan / Anti-IDOR Tenant (HTTP 404 Not Found)

```json
{
    "success": false,
    "message": "Endpoint atau sumber daya yang diminta tidak ditemukan.",
    "errors": null
}
```

---

## 3. Matriks Hak Akses & Separation of Duties (SoD)

| Modul Operasional                    | Super Admin | Admin Org | Finance  | Verifikator | Manajer  | Petugas  | Auditor  | Relawan    | Donatur | Penerima |
| ------------------------------------ | ----------- | --------- | -------- | ----------- | -------- | -------- | -------- | ---------- | ------- | -------- |
| **Kelola Organisasi & Pengguna**     | Full        | Full Org  | -        | -           | -        | -        | -        | -          | -       | -        |
| **Dynamic Role Management**          | Full        | Full Org  | -        | -           | -        | -        | -        | -          | -       | -        |
| **Katalog Program Donasi**           | Full        | Full Org  | Lihat    | Lihat       | Full Org | Lihat    | Lihat    | Lihat      | Lihat   | Lihat    |
| **Donatur & Profil Publik**          | Full        | Full Org  | Lihat    | Lihat       | Lihat    | -        | Lihat    | -          | Sendiri | -        |
| **Verifikasi Donasi Uang**           | Full        | Full Org  | Full Org | Full Org    | -        | -        | Lihat    | -          | -       | -        |
| **Verifikasi Donasi Barang**         | Full        | Full Org  | Full Org | Full Org    | -        | Full Org | Lihat    | -          | -       | -        |
| **Inventaris Stok Gudang**           | Full        | Full Org  | Lihat    | Lihat       | -        | Lihat    | Lihat    | Lihat      | -       | -        |
| **Data Penerima Bantuan (Mustahik)** | Full        | Full Org  | -        | -           | -        | Full Org | Lihat    | -          | -       | Sendiri  |
| **Survei & Penilaian Kelayakan**     | Full        | Full Org  | -        | -           | -        | Full Org | Lihat    | -          | -       | -        |
| **Penyaluran Bantuan Sosial**        | Full        | Full Org  | -        | -           | -        | Full Org | Lihat    | Konfirmasi | -       | Sendiri  |
| **Keuangan, Kas & Pengeluaran**      | Full        | Full Org  | Full Org | -           | -        | -        | Lihat    | -          | -       | -        |
| **Laporan & Ekspor CSV UTF-8**       | Full        | Full Org  | Full Org | -           | Full Org | -        | Full Org | -          | -       | -        |
| **Jejak Audit (Audit Trail)**        | Full        | Full Org  | -        | -           | -        | -        | Full Org | -          | -       | -        |

---

## 4. Katalog Endpoint REST API

### 4.1. Pemeriksaan Kesehatan Sistem (Health Check)

| Method | Endpoint                     | Hak Akses | Keterangan                                                   |
| ------ | ---------------------------- | --------- | ------------------------------------------------------------ |
| `GET`  | `/health`                    | Publik    | Status konektivitas API, Database MySQL, Cache, dan Storage. |
| `GET`  | `/health/error-simulation`   | Publik    | Simulasi error 500 terstandarisasi.                          |
| `GET`  | `/health/business-exception` | Publik    | Simulasi business exception 422 terstandarisasi.             |

### 4.2. Autentikasi, Akun & Dynamic Role Management

| Method   | Endpoint                           | Hak Akses           | Keterangan                                                                   |
| -------- | ---------------------------------- | ------------------- | ---------------------------------------------------------------------------- |
| `POST`   | `/auth/register`                   | Publik              | Registrasi akun baru (default role: Donatur).                                |
| `POST`   | `/auth/login`                      | Publik              | Login mendapatkan Sanctum token (dilindungi rate limiter 5 percobaan/menit). |
| `GET`    | `/auth/me`                         | Authenticated       | Profil pengguna aktif beserta roles dan permissions.                         |
| `PUT`    | `/auth/profile`                    | Authenticated       | Memperbarui nama dan nomor telepon.                                          |
| `POST`   | `/auth/change-password`            | Authenticated       | Mengubah password akun.                                                      |
| `POST`   | `/auth/logout`                     | Authenticated       | Mencabut token aktif saat ini.                                               |
| `GET`    | `/auth/tokens`                     | Authenticated       | Daftar seluruh token aktif pengguna.                                         |
| `DELETE` | `/auth/tokens/{id}`                | Authenticated       | Mencabut token spesifik berdasarkan ID.                                      |
| `GET`    | `/auth/roles`                      | Admin / Super Admin | Menampilkan daftar seluruh role dan perizinannya.                            |
| `POST`   | `/auth/roles`                      | Admin / Super Admin | Membuat custom role dinamis baru.                                            |
| `GET`    | `/auth/roles/{id}`                 | Admin / Super Admin | Detail role spesifik dan perizinannya.                                       |
| `PUT`    | `/auth/roles/{id}`                 | Admin / Super Admin | Mengubah nama role dan memperbarui permissions.                              |
| `DELETE` | `/auth/roles/{id}`                 | Admin / Super Admin | Menghapus custom role (role sistem dilarang dihapus).                        |
| `POST`   | `/auth/roles/{id}/permissions`     | Admin / Super Admin | Menyinkronkan daftar permission pada role.                                   |
| `GET`    | `/auth/permissions`                | Admin / Super Admin | Daftar seluruh 28 permissions sistem.                                        |
| `POST`   | `/auth/users/{userId}/assign-role` | Admin / Super Admin | Memberikan role kepada pengguna.                                             |
| `POST`   | `/auth/users/{userId}/remove-role` | Admin / Super Admin | Mencabut role dari pengguna.                                                 |

### 4.3. Manajemen Multi-Tenant Organisasi

| Method   | Endpoint                       | Hak Akses                     | Keterangan                                    |
| -------- | ------------------------------ | ----------------------------- | --------------------------------------------- |
| `GET`    | `/organizations`               | Super Admin / Admin / Auditor | Daftar organisasi terdaftar.                  |
| `POST`   | `/organizations`               | Super Admin Platform          | Mendaftarkan yayasan/organisasi baru.         |
| `GET`    | `/organizations/{id}`          | Super Admin / Admin Org       | Detail profil dan legalitas organisasi.       |
| `PUT`    | `/organizations/{id}`          | Super Admin / Admin Org       | Memperbarui profil dan kontak organisasi.     |
| `PUT`    | `/organizations/{id}/settings` | Super Admin / Admin Org       | Memperbarui pengaturan keuangan dan branding. |
| `POST`   | `/organizations/{id}/logo`     | Super Admin / Admin Org       | Upload logo organisasi (PNG/JPG/WEBP).        |
| `DELETE` | `/organizations/{id}`          | Super Admin Platform          | Soft-delete organisasi.                       |

### 4.4. Program Donasi

| Method   | Endpoint                       | Hak Akses                    | Keterangan                                                          |
| -------- | ------------------------------ | ---------------------------- | ------------------------------------------------------------------- | ----------------------------- |
| `GET`    | `/programs`                    | Publik                       | Katalog program donasi aktif terpublikasi (Cache versi cepat).      |
| `GET`    | `/programs/{slug}`             | Publik                       | Detail program donasi, capaian dana, dan sisa hari.                 |
| `GET`    | `/admin/programs`              | Staf Organisasi & Auditor    | Daftar seluruh program internal yayasan.                            |
| `POST`   | `/admin/programs`              | Admin Org / Manajer Program  | Membuat program donasi baru (dengan upload cover).                  |
| `GET`    | `/admin/programs/{id}`         | Staf Organisasi & Auditor    | Detail program internal beserta statistik donasi.                   |
| `PUT`    | `/admin/programs/{id}`         | Admin Org / Manajer Program  | Memperbarui data dan target program.                                |
| `PATCH`  | `/admin/programs/{id}/publish` | Admin Org / Manajer Program  | Mengaktifkan/menonaktifkan publikasi ke katalog publik.             |
| `PATCH`  | `/admin/programs/{id}/status`  | Admin Org / Manajer Program  | Mengubah status program (`draft`, `active`, `completed`, `closed`). |
| `DELETE` | `/admin/programs/{id}`         | Super Admin / Admin Org      | Menghapus program (jika belum ada transaksi donasi).                |
| `GET     | POST`                          | `/admin/donation-categories` | Admin Org / Manajer Program                                         | CRUD kategori program donasi. |

### 4.5. Donasi Uang (Money Donations)

| Method | Endpoint                             | Hak Akses                               | Keterangan                                               |
| ------ | ------------------------------------ | --------------------------------------- | -------------------------------------------------------- |
| `POST` | `/donations/money`                   | Publik / Donatur                        | Inisiasi donasi uang dengan kode unik otomatis.          |
| `GET`  | `/donations/{code}`                  | Publik / Donatur                        | Cek status transaksi donasi berdasarkan kode unik.       |
| `POST` | `/donations/{code}/payment-proof`    | Publik / Donatur                        | Upload bukti transfer pembayaran (JPG/PNG/PDF).          |
| `GET`  | `/admin/donations/money`             | Finance / Verifikator / Admin / Auditor | Daftar transaksi donasi uang masuk.                      |
| `GET`  | `/admin/donations/money/{id}`        | Finance / Verifikator / Admin / Auditor | Detail bukti pembayaran dan transaksi perbankan.         |
| `POST` | `/admin/donations/money/{id}/verify` | Finance / Verifikator / Admin Org       | Verifikasi pembayaran (otomatis mendebit kas & program). |
| `POST` | `/admin/donations/money/{id}/reject` | Finance / Verifikator / Admin Org       | Menolak donasi dengan catatan alasan penolakan.          |

### 4.6. Donasi Barang & Inventaris Gudang (Goods Donations & Warehouse)

| Method | Endpoint                              | Hak Akses                         | Keterangan                                                   |
| ------ | ------------------------------------- | --------------------------------- | ------------------------------------------------------------ | ---------------------------- |
| `POST` | `/donations/goods`                    | Publik / Donatur                  | Inisiasi donasi barang fisik (mendukung multi-item).         |
| `GET`  | `/donations/goods/{code}`             | Publik / Donatur                  | Cek status pengiriman donasi barang.                         |
| `POST` | `/donations/{code}/delivery`          | Publik / Donatur                  | Memperbarui nama kurir dan nomor resi pengiriman.            |
| `GET`  | `/admin/donations/goods`              | Staf Organisasi & Auditor         | Daftar riwayat donasi barang masuk.                          |
| `GET`  | `/admin/donations/goods/inventory`    | Staf Organisasi & Auditor         | **Stok inventaris barang di gudang** siap salur (real-time). |
| `GET`  | `/admin/donations/goods/{id}`         | Staf Organisasi & Auditor         | Rincian barang, taksiran nilai, dan status fisik.            |
| `POST` | `/admin/donations/goods/{id}/receive` | Admin Org / Verifikator / Petugas | Konfirmasi penerimaan fisik dan penempatan rak gudang.       |
| `POST` | `/admin/donations/goods/{id}/reject`  | Admin Org / Verifikator / Petugas | Menolak barang (rusak/tidak layak) menjadi status disposed.  |
| `GET   | POST`                                 | `/admin/item-categories`          | Admin Org / Manajer Program                                  | CRUD kategori barang donasi. |

### 4.7. Penerima Bantuan Sosial (Beneficiaries / Mustahik)

| Method   | Endpoint                                        | Hak Akses                        | Keterangan                                                    |
| -------- | ----------------------------------------------- | -------------------------------- | ------------------------------------------------------------- |
| `GET`    | `/admin/beneficiaries`                          | Petugas Sosial / Admin / Auditor | Daftar penerima manfaat terdaftar.                            |
| `POST`   | `/admin/beneficiaries`                          | Petugas Sosial / Admin Org       | Mendaftarkan penerima manfaat baru beserta keluarga.          |
| `GET`    | `/admin/beneficiaries/{id}`                     | Petugas Sosial / Admin / Auditor | Profil lengkap, NIK, alamat, dan riwayat bansos.              |
| `PUT`    | `/admin/beneficiaries/{id}`                     | Petugas Sosial / Admin Org       | Memperbarui biodata dan kondisi ekonomi.                      |
| `DELETE` | `/admin/beneficiaries/{id}`                     | Super Admin / Admin Org          | Soft-delete data mustahik (Petugas/Finance dilarang).         |
| `POST`   | `/admin/beneficiaries/{id}/assign`              | Petugas Sosial / Admin Org       | Menugaskan Petugas Sosial penanggung jawab survei.            |
| `POST`   | `/admin/beneficiaries/{id}/documents`           | Petugas Sosial / Admin Org       | Upload berkas KTP, KK, SKTM (PDF/JPG/PNG).                    |
| `POST`   | `/admin/beneficiaries/documents/{docId}/verify` | Petugas Sosial / Admin Org       | Verifikasi keabsahan dokumen kependudukan.                    |
| `PATCH`  | `/admin/beneficiaries/{id}/status`              | Petugas Sosial / Admin Org       | Update status mustahik (`active`, `inactive`, `blacklisted`). |

### 4.8. Pengajuan Bantuan, Survei Lapangan & Penilaian Kelayakan

| Method | Endpoint                                          | Hak Akses                        | Keterangan                                                 |
| ------ | ------------------------------------------------- | -------------------------------- | ---------------------------------------------------------- |
| `POST` | `/beneficiary-portal/applications`                | Penerima Bantuan                 | Mengajukan permohonan bansos secara mandiri via portal.    |
| `GET`  | `/beneficiary-portal/applications`                | Penerima Bantuan                 | Memantau riwayat pengajuan mandiri miliknya.               |
| `GET`  | `/admin/assistance-applications`                  | Petugas Sosial / Admin / Auditor | Daftar permohonan bansos masuk.                            |
| `POST` | `/admin/assistance-applications`                  | Petugas Sosial / Admin Org       | Mendaftarkan permohonan atas nama warga prasejahtera.      |
| `GET`  | `/admin/assistance-applications/{id}`             | Petugas Sosial / Admin / Auditor | Detail pengajuan, kelengkapan berkas, dan histori.         |
| `POST` | `/admin/assistance-applications/{id}/review`      | Petugas Sosial / Admin Org       | Review administratif permohonan (`approved`/`rejected`).   |
| `POST` | `/admin/assistance-applications/{id}/surveys`     | Petugas Sosial / Admin Org       | Mencatat hasil survei lapangan, foto rumah, dan geotag.    |
| `GET`  | `/admin/assistance-applications/{id}/surveys`     | Petugas Sosial / Admin / Auditor | Riwayat lembar survei lapangan.                            |
| `POST` | `/admin/assistance-applications/{id}/assessments` | Petugas Sosial / Admin Org       | Penilaian skor kelayakan bansos (`eligible`/`ineligible`). |
| `GET`  | `/admin/assistance-applications/{id}/assessments` | Petugas Sosial / Admin / Auditor | Histori penilaian kelayakan.                               |

### 4.9. Penyaluran Bantuan Sosial (Assistance Distribution)

| Method | Endpoint                                            | Hak Akses                           | Keterangan                                               |
| ------ | --------------------------------------------------- | ----------------------------------- | -------------------------------------------------------- |
| `POST` | `/admin/assistance-applications/{id}/distributions` | Petugas Sosial / Admin Org          | Menjadwalkan penyaluran bansos uang/barang/jasa.         |
| `GET`  | `/admin/assistance-distributions`                   | Petugas / Admin / Auditor / Relawan | Daftar seluruh jadwal dan riwayat distribusi bansos.     |
| `GET`  | `/admin/assistance-distributions/{id}`              | Petugas / Admin / Auditor / Relawan | Detail penerima, jenis bantuan, barang, dan dana.        |
| `POST` | `/admin/assistance-distributions/{id}/status`       | Petugas / Admin / Relawan           | Konfirmasi penyerahan bansos & upload tanda tangan/foto. |

### 4.10. Manajemen Keuangan & Pengeluaran (Financial & Expense Governance)

| Method | Endpoint                       | Hak Akses                   | Keterangan                                                |
| ------ | ------------------------------ | --------------------------- | --------------------------------------------------------- | --------------------------------------- |
| `GET`  | `/admin/finances/summary`      | Finance / Admin / Auditor   | Ringkasan saldo kas berjalan, kredit, debit, dan alokasi. |
| `GET`  | `/admin/finances/transactions` | Finance / Admin / Auditor   | Buku besar mutasi kas (Fund Transactions).                |
| `POST` | `/admin/finances/transactions` | Finance / Admin Org         | Pencatatan mutasi kas manual (Auditor dilarang).          |
| `GET`  | `/admin/finances/allocations`  | Finance / Admin / Auditor   | Daftar alokasi dana program donasi ke kas organisasi.     |
| `POST` | `/admin/finances/allocations`  | Finance / Admin Org         | Eksekusi alokasi dana program ke kas yayasan.             |
| `GET`  | `/admin/expenses`              | Finance / Admin / Auditor   | Daftar catatan pengeluaran operasional & program.         |
| `POST` | `/admin/expenses`              | Finance / Admin Org         | Mencatat pengeluaran baru (upload bukti kuitansi).        |
| `GET`  | `/admin/expenses/{id}`         | Finance / Admin / Auditor   | Detail pengeluaran dan status approval.                   |
| `POST` | `/admin/expenses/{id}/approve` | Finance / Admin Org         | Menyetujui pengeluaran pending (otomatis mendebit kas).   |
| `GET   | POST`                          | `/admin/expense-categories` | Finance / Admin Org                                       | CRUD kategori pos pengeluaran anggaran. |

### 4.11. Laporan Berkala & Ekspor CSV UTF-8 BOM

| Method | Endpoint                              | Hak Akses                           | Keterangan                                                |
| ------ | ------------------------------------- | ----------------------------------- | --------------------------------------------------------- |
| `GET`  | `/admin/reports/cash-flow`            | Finance / Admin / Auditor / Manajer | Laporan arus kas, saldo awal, pemasukan, dan pengeluaran. |
| `GET`  | `/admin/reports/donations`            | Finance / Admin / Auditor / Manajer | Laporan analitik donasi uang dan barang terverifikasi.    |
| `GET`  | `/admin/reports/distributions`        | Finance / Admin / Auditor / Manajer | Laporan penyaluran bansos, sebaran wilayah, dan mustahik. |
| `GET`  | `/admin/reports/expenses`             | Finance / Admin / Auditor / Manajer | Laporan realisasi pengeluaran per pos anggaran.           |
| `GET`  | `/admin/reports/export/cash-flow`     | Finance / Admin / Auditor / Manajer | Ekspor CSV arus kas (Excel-ready UTF-8 BOM).              |
| `GET`  | `/admin/reports/export/donations`     | Finance / Admin / Auditor / Manajer | Ekspor CSV rekap donatur dan transaksi donasi.            |
| `GET`  | `/admin/reports/export/distributions` | Finance / Admin / Auditor / Manajer | Ekspor CSV rekap penerima dan rincian bantuan.            |
| `GET`  | `/admin/reports/export/expenses`      | Finance / Admin / Auditor / Manajer | Ekspor CSV rincian pengeluaran operasional yayasan.       |

### 4.12. Laporan Transparansi Publik (Public Transparency Portal)

| Method | Endpoint                             | Hak Akses | Keterangan                                                         |
| ------ | ------------------------------------ | --------- | ------------------------------------------------------------------ |
| `GET`  | `/transparency/programs/{slug}`      | Publik    | Transparansi program, donatur (nama disamarkan), dan penyaluran.   |
| `GET`  | `/transparency/organizations/{slug}` | Publik    | Transparansi yayasan, total dana terhimpun, dan total tersalurkan. |

### 4.13. Notifikasi Pengguna & Queue Worker

| Method | Endpoint                   | Hak Akses     | Keterangan                                           |
| ------ | -------------------------- | ------------- | ---------------------------------------------------- |
| `GET`  | `/notifications`           | Authenticated | Daftar notifikasi status donasi & bansos milik user. |
| `POST` | `/notifications/{id}/read` | Authenticated | Menandai satu notifikasi telah dibaca.               |
| `POST` | `/notifications/read-all`  | Authenticated | Menandai seluruh notifikasi telah dibaca.            |

### 4.14. Jejak Audit Keamanan (Security Audit Trail)

| Method | Endpoint                 | Hak Akses                         | Keterangan                                                 |
| ------ | ------------------------ | --------------------------------- | ---------------------------------------------------------- |
| `GET`  | `/admin/audit-logs`      | Super Admin / Admin Org / Auditor | Daftar log aktivitas, user agent, IP, dan timestamp.       |
| `GET`  | `/admin/audit-logs/{id}` | Super Admin / Admin Org / Auditor | Rincian rekaman perubahan data sebelum dan sesudah mutasi. |

---

## 5. Keamanan & Rate Limiting

- **Rate Limiting Transaksi Donasi:** Dibatasi maksimal 10 request per menit per IP (`throttle:donations-limiter`) untuk mencegah spamming transaksi.
- **Rate Limiting Login:** Dibatasi maksimal 5 percobaan login gagal per menit per IP (`throttle:login-limiter`).
- **Security Headers:** Seluruh respon API menyertakan header proteksi bawaan:
    - `X-Content-Type-Options: nosniff`
    - `X-Frame-Options: SAMEORIGIN`
    - `X-XSS-Protection: 1; mode=block`
    - `Referrer-Policy: strict-origin-when-cross-origin`
    - `Strict-Transport-Security: max-age=31536000; includeSubDomains` (pada HTTPS produksi).
