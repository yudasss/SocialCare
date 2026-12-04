import { getEcho } from './echo';

/**
 * SocialCare Real-Time WebSocket & Live Notification Manager
 * Mengatur langganan private channel Laravel Reverb berdasarkan peran dan organisasi.
 * Menghubungkan event masuk langsung ke Toast Notification dan pembaruan Livewire.
 */
class RealtimeManager {
    constructor() {
        this.echo = null;
        this.subscribedChannels = new Set();
        this.userId = null;
        this.orgId = null;
        this.isSuperAdmin = false;
    }

    /**
     * Inisialisasi listener real-time sesuai identitas pengguna aktif
     */
    init(userData = {}) {
        this.userId = userData.userId || null;
        this.orgId = userData.organizationId || null;
        this.isSuperAdmin = Boolean(userData.isSuperAdmin);

        this.echo = getEcho();
        if (!this.echo) return;

        // 1. Langganan ke Private User Channel (Notifikasi Personal)
        if (this.userId) {
            this.subscribeUser(this.userId);
        }

        // 2. Langganan ke Private Organization Channel (Operasional Yayasan)
        if (this.orgId) {
            this.subscribeOrganization(this.orgId);
        }

        // 3. Langganan ke Global Admin Channel (Super Admin Platform)
        if (this.isSuperAdmin) {
            this.subscribeGlobalAdmin();
        }
    }

    /**
     * Langganan notifikasi pengguna pribadi (User Channel)
     */
    subscribeUser(userId) {
        const channelName = `private-user.${userId}`;
        if (this.subscribedChannels.has(channelName)) return;

        this.echo.private(`user.${userId}`)
            .listen('.donation.verified', (event) => {
                this.triggerNotification({
                    title: 'Donasi Terverifikasi!',
                    message: `Donasi Anda sebesar Rp ${this.formatRupiah(event.amount)} telah sah diverifikasi. Terima kasih atas kedermawanan Anda!`,
                    type: 'success',
                });
                this.refreshLivewire();
            })
            .listen('.application.status_changed', (event) => {
                this.triggerNotification({
                    title: 'Pembaruan Permohonan Bantuan',
                    message: `Status permohonan bansos Anda diperbarui: ${event.status_label || event.status}.`,
                    type: 'info',
                });
                this.refreshLivewire();
            });

        this.subscribedChannels.add(channelName);
    }

    /**
     * Langganan aktivitas operasional organisasi (Organization Channel)
     */
    subscribeOrganization(orgId) {
        const channelName = `private-organization.${orgId}`;
        if (this.subscribedChannels.has(channelName)) return;

        this.echo.private(`organization.${orgId}`)
            .listen('.donation.created', (event) => {
                this.triggerNotification({
                    title: 'Donasi Baru Masuk',
                    message: `Donasi masuk kode ${event.donation_code} sebesar Rp ${this.formatRupiah(event.amount)}. Menunggu verifikasi.`,
                    type: 'info',
                });
                this.refreshLivewire();
            })
            .listen('.donation.verified', (event) => {
                this.triggerNotification({
                    title: 'Donasi Berhasil Diverifikasi',
                    message: `Donasi ${event.donation_code} telah diverifikasi. Saldo kas bertambah.`,
                    type: 'success',
                });
                this.refreshLivewire();
            })
            .listen('.application.submitted', (event) => {
                this.triggerNotification({
                    title: 'Pengajuan Bansos Baru',
                    message: `Permohonan bansos baru diajukan oleh mustahik. Prioritas: ${event.urgency_level || 'Normal'}.`,
                    type: 'warning',
                });
                this.refreshLivewire();
            })
            .listen('.expense.approved', (event) => {
                this.triggerNotification({
                    title: 'Pengeluaran Kas Disetujui',
                    message: `Pengeluaran ${event.expense_code} sebesar Rp ${this.formatRupiah(event.amount)} disetujui melalui Maker-Checker.`,
                    type: 'info',
                });
                this.refreshLivewire();
            })
            .listen('.distribution.completed', (event) => {
                this.triggerNotification({
                    title: 'Distribusi Bantuan Selesai',
                    message: `Penyaluran bantuan ${event.distribution_code} telah tuntas dilaksanakan dengan BAST digital.`,
                    type: 'success',
                });
                this.refreshLivewire();
            });

        this.subscribedChannels.add(channelName);
    }

    /**
     * Langganan notifikasi global platform (Super Admin)
     */
    subscribeGlobalAdmin() {
        const channelName = 'private-admin.global';
        if (this.subscribedChannels.has(channelName)) return;

        this.echo.private('admin.global')
            .listen('.organization.registered', (event) => {
                this.triggerNotification({
                    title: 'Pendaftaran Yayasan Baru',
                    message: `Yayasan ${event.organization_name} telah mendaftar dan menunggu verifikasi legalitas.`,
                    type: 'info',
                });
                this.refreshLivewire();
            })
            .listen('.complaint.escalated', (event) => {
                this.triggerNotification({
                    title: 'Eskalasi Pengaduan Mendesak',
                    message: `Tiket pengaduan ${event.ticket_number} telah dieskalasi ke tingkat platform.`,
                    type: 'error',
                });
                this.refreshLivewire();
            });

        this.subscribedChannels.add(channelName);
    }

    /**
     * Memancarkan Toast Notification ke Alpine.js UI
     */
    triggerNotification({ title, message, type = 'info' }) {
        window.dispatchEvent(new CustomEvent('socialcare:notify', {
            detail: { title, message, type }
        }));

        // Trigger flash notification container Alpine
        window.dispatchEvent(new CustomEvent('toast-notify', {
            detail: { message: `${title}: ${message}`, type }
        }));
    }

    /**
     * Memicu pembaruan Livewire secara reaktif saat ada data baru
     */
    refreshLivewire() {
        if (window.Livewire) {
            window.Livewire.dispatch('refreshData');
        }
    }

    /**
     * Helper Format Rupiah
     */
    formatRupiah(number) {
        return new Intl.NumberFormat('id-ID').format(number || 0);
    }
}

export const realtimeManager = new RealtimeManager();
export default realtimeManager;
