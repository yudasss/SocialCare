import apiClient from './apiClient';

export const complaintService = {
    /**
     * Mengajukan pengaduan masyarakat / donatur
     */
    async submitComplaint(payload) {
        return await apiClient.post('/complaints', payload);
    },

    /**
     * Melacak status tindak lanjut tiket pengaduan
     */
    async trackComplaint(ticketNumber) {
        return await apiClient.get(`/complaints/track/${ticketNumber}`);
    },

    /**
     * Memperbarui status penanganan pengaduan (Admin / Super Admin)
     */
    async updateStatus(complaintId, payload) {
        return await apiClient.post(`/admin/complaints/${complaintId}/status`, payload);
    },
};

export default complaintService;
