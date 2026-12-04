import apiClient from './apiClient';

export const authService = {
    /**
     * Autentikasi Pengguna & Penerbitan Token Sanctum
     */
    async login(email, password, deviceName = 'Web Browser') {
        const response = await apiClient.post('/auth/login', {
            email,
            password,
            device_name: deviceName,
        });

        if (response?.data?.token) {
            sessionStorage.setItem('socialcare_api_token', response.data.token);
        }

        return response;
    },

    /**
     * Mengambil Profil Pengguna Aktif & Daftar Hak Akses (Permissions)
     */
    async me() {
        return await apiClient.get('/auth/me');
    },

    /**
     * Logout & Revokasi Token Sanctum
     */
    async logout() {
        try {
            await apiClient.post('/auth/logout');
        } finally {
            sessionStorage.removeItem('socialcare_api_token');
            localStorage.removeItem('socialcare_api_token');
        }
    },

    /**
     * Registrasi Akun Publik (Donatur / Mustahik)
     */
    async register(payload) {
        return await apiClient.post('/auth/register', payload);
    },
};

export default authService;
