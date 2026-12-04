import apiClient from './apiClient';

export const donationService = {
    /**
     * Mengambil daftar donasi terverifikasi publik
     */
    async getPublicDonations(params = {}) {
        return await apiClient.get('/donations', { params });
    },

    /**
     * Membuat donasi uang baru (Midtrans Snap Checkout / Transfer Bank Manual)
     */
    async createMoneyDonation(payload) {
        return await apiClient.post('/donations/money', payload);
    },

    /**
     * Membuat donasi barang baru
     */
    async createGoodsDonation(payload) {
        return await apiClient.post('/donations/goods', payload);
    },

    /**
     * Upload bukti transfer pembayaran donasi manual
     */
    async uploadPaymentProof(donationId, file) {
        const formData = new FormData();
        formData.append('proof_file', file);
        return await apiClient.post(`/donations/${donationId}/proof`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
    },

    /**
     * Verifikasi transaksi donasi oleh Verifikator Donasi
     */
    async verifyDonation(donationId, payload = {}) {
        return await apiClient.post(`/admin/donations/${donationId}/verify`, payload);
    },

    /**
     * Penolakan donasi masuk dengan alasan resmi
     */
    async rejectDonation(donationId, reason) {
        return await apiClient.post(`/admin/donations/${donationId}/reject`, { reason });
    },

    /**
     * Mengambil detail transaksi dan kuitansi donasi resmi
     */
    async getReceipt(donationCode) {
        return await apiClient.get(`/donations/${donationCode}/receipt`);
    },
};

export default donationService;
