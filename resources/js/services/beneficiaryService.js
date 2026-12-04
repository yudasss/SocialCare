import apiClient from './apiClient';

export const beneficiaryService = {
    /**
     * Mengajukan permohonan bantuan sosial baru dari Portal Mustahik
     */
    async submitApplication(payload) {
        return await apiClient.post('/beneficiary-portal/applications', payload);
    },

    /**
     * Mengambil daftar permohonan bantuan milik pemohon aktif
     */
    async getMyApplications(params = {}) {
        return await apiClient.get('/beneficiary-portal/applications', { params });
    },

    /**
     * Mengunggah berkas persyaratan (KTP, KK, SKTM)
     */
    async uploadDocument(beneficiaryId, documentType, file) {
        const formData = new FormData();
        formData.append('document_type', documentType);
        formData.append('file', file);
        return await apiClient.post(`/admin/beneficiaries/${beneficiaryId}/documents`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
    },

    /**
     * Mengambil riwayat penyaluran bantuan yang telah diterima mustahik
     */
    async getMyDistributions(applicationId) {
        return await apiClient.get(`/beneficiary-portal/applications/${applicationId}/distributions`);
    },
};

export default beneficiaryService;
