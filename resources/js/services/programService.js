import apiClient from './apiClient';

export const programService = {
    /**
     * Mengambil daftar program sosial dan kampanye terbuka
     */
    async getPrograms(params = {}) {
        return await apiClient.get('/programs', { params });
    },

    /**
     * Mengambil detail program dan riwayat capaian
     */
    async getProgram(slugOrId) {
        return await apiClient.get(`/programs/${slugOrId}`);
    },

    /**
     * Membuat kampanye donasi baru oleh Manajer Program / Admin Organisasi
     */
    async createProgram(payload) {
        return await apiClient.post('/admin/programs', payload);
    },

    /**
     * Memperbarui informasi program atau target donasi
     */
    async updateProgram(id, payload) {
        return await apiClient.put(`/admin/programs/${id}`, payload);
    },

    /**
     * Memublikasikan program donasi ke publik
     */
    async publishProgram(id) {
        return await apiClient.patch(`/admin/programs/${id}/publish`);
    },
};

export default programService;
