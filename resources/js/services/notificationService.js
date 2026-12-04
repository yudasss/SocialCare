import apiClient from './apiClient';

export const notificationService = {
    /**
     * Mengambil daftar notifikasi terautentikasi pengguna
     */
    async getNotifications(params = {}) {
        return await apiClient.get('/notifications', { params });
    },

    /**
     * Menandai satu notifikasi sebagai telah dibaca
     */
    async markAsRead(notificationId) {
        return await apiClient.patch(`/notifications/${notificationId}/read`);
    },

    /**
     * Menandai seluruh notifikasi sebagai telah dibaca
     */
    async markAllAsRead() {
        return await apiClient.post('/notifications/mark-all-read');
    },
};

export default notificationService;
