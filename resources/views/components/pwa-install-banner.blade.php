<div x-data="{
    deferredPrompt: null,
    showBanner: false,
    dismissed: false,
    init() {
        if (localStorage.getItem('pwa_dismissed') === 'true') {
            return;
        }
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            this.deferredPrompt = e;
            this.showBanner = true;
        });
        window.addEventListener('appinstalled', () => {
            this.showBanner = false;
            this.deferredPrompt = null;
        });
    },
    async install() {
        if (!this.deferredPrompt) return;
        this.deferredPrompt.prompt();
        const { outcome } = await this.deferredPrompt.userChoice;
        if (outcome === 'accepted') {
            this.showBanner = false;
        }
        this.deferredPrompt = null;
    },
    dismiss() {
        this.showBanner = false;
        localStorage.setItem('pwa_dismissed', 'true');
    }
}"
x-show="showBanner && !dismissed"
x-transition:enter="transition ease-out duration-300"
x-transition:enter-start="opacity-0 translate-y-4"
x-transition:enter-end="opacity-100 translate-y-0"
x-transition:leave="transition ease-in duration-200"
x-transition:leave-start="opacity-100 translate-y-0"
x-transition:leave-end="opacity-0 translate-y-4"
class="bg-slate-900 text-white px-4 py-3 shadow-2xl fixed bottom-0 inset-x-0 z-40 border-t border-slate-800"
style="display: none;">
    <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-3">
        <div class="flex items-center space-x-3 text-center sm:text-left">
            <img src="{{ asset('icons/icon.svg') }}?v={{ @filemtime(public_path('icons/icon.svg')) ?: '20261129' }}" alt="SocialCare App" class="w-10 h-10 rounded-xl shrink-0 shadow-md">
            <div>
                <p class="text-sm font-semibold text-white">Pasang Aplikasi SocialCare di HP</p>
                <p class="text-xs text-slate-400">Akses cepat laporan penyaluran dan donasi kapan pun tanpa unduh file besar (PWA).</p>
            </div>
        </div>
        <div class="flex items-center space-x-2 shrink-0">
            <button @click="install()" class="px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-500 text-white text-xs font-semibold shadow-md shadow-brand-500/20 active:scale-95 transition-all flex items-center space-x-1.5">
                <x-icon name="download" class="w-3.5 h-3.5" />
                <span>Pasang Sekarang</span>
            </button>
            <button @click="dismiss()" class="p-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition-colors" title="Tutup">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    </div>
</div>

