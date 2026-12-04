<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50 antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koneksi Terputus (Offline) — SocialCare</title>
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">
    <meta name="theme-color" content="#f95716">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="h-full flex items-center justify-center p-4 font-sans text-slate-800"
      x-data="{
          isOnline: navigator.onLine,
          init() {
              window.addEventListener('online', () => {
                  this.isOnline = true;
                  setTimeout(() => window.location.reload(), 800);
              });
              window.addEventListener('offline', () => {
                  this.isOnline = false;
              });
          }
      }">

    <div class="max-w-md w-full bg-white rounded-3xl p-8 border border-slate-200/80 shadow-xl text-center space-y-6">
        <!-- Offline Icon Graphic -->
        <div class="w-20 h-20 rounded-3xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center mx-auto shadow-inner">
            <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.5 10.5a5 5 0 017.07 0m-9.9 2.83a9 9 0 0112.73 0M1.41 6.34a13 13 0 0118.38 0M12 20h.01"></path>
            </svg>
        </div>

        <div>
            <div class="inline-flex items-center space-x-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200 mb-2">
                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                <span>Mode Offline Aktif</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Koneksi Internet Terputus</h1>
            <p class="text-xs text-slate-500 mt-2 leading-relaxed">
                Anda sedang tidak terhubung ke jaringan internet. Halaman ini disimpan oleh Progressive Web App (PWA) agar Anda tetap mendapatkan informasi status sistem.
            </p>
        </div>

        <div class="bg-slate-50 rounded-2xl p-4 border border-slate-100 text-left text-xs text-slate-600 space-y-2">
            <div class="flex items-center space-x-2 font-bold text-slate-800">
                <span class="w-1.5 h-1.5 rounded-full bg-brand-500"></span>
                <span>Panduan Sederhana:</span>
            </div>
            <ul class="list-disc list-inside space-y-1 text-[11px] text-slate-500">
                <li>Periksa sambungan Wi-Fi atau data seluler perangkat Anda.</li>
                <li>Sistem akan otomatis memuat ulang saat koneksi tersambung kembali.</li>
                <li>Data transaksi terakhir tersimpan secara aman di cache lokal.</li>
            </ul>
        </div>

        <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-2">
            <button type="button"
                    onclick="window.location.reload()"
                    class="w-full sm:w-auto px-6 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl shadow-md shadow-brand-500/20 active:scale-95 transition-all cursor-pointer">
                Coba Muat Ulang
            </button>
            <a href="/"
               class="w-full sm:w-auto px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">
                Kembali ke Beranda
            </a>
        </div>

        <p class="text-[10px] text-slate-400">
            SocialCare Enterprise PWA Engine &bull; Service Worker Cache Active
        </p>
    </div>
</body>
</html>

