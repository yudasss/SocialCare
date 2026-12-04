import apiClient from './apiClient';

export const distributionService = {
    /**
     * Mengambil daftar tugas distribusi bantuan terpaginasi
     */
    async getDistributions(params = {}) {
        return await apiClient.get('/admin/distributions', { params });
    },

    /**
     * Memperbarui status distribusi (dalam pengiriman / selesai / gagal)
     */
    async updateStatus(distributionId, payload) {
        return await apiClient.post(`/admin/distributions/${distributionId}/status`, payload);
    },

    /**
     * Mengunggah Berita Acara Serah Terima (BAST) digital beserta bukti foto dan tanda tangan
     */
    async uploadBast(distributionId, formData) {
        return await apiClient.post(`/admin/distributions/${distributionId}/bast`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
    },
};

export default distributionService;
