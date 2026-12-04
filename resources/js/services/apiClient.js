import axios from 'axios';

/**
 * SocialCare Centralized API Client (Axios)
 * Terintegrasi penuh dengan Laravel Sanctum RESTful API (/api/v1).
 * Mengatur CSRF Token, Bearer Authentication, interceptor respon terstandarisasi,
 * dan event dispatcher untuk unauthorized (401), forbidden (403), dan validation errors (422).
 */
const apiClient = axios.create({
    baseURL: '/api/v1',
    headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
    timeout: 30000,
});

// Request Interceptor: Injeksi CSRF dan Bearer Token Sanctum
apiClient.interceptors.request.use(
    (config) => {
        // Ambil CSRF Token dari meta tag HTML
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (csrfToken) {
            config.headers['X-CSRF-TOKEN'] = csrfToken;
        }

        // Ambil Bearer Token dari session storage atau memory (jika ada)
        const token = sessionStorage.getItem('socialcare_api_token') || localStorage.getItem('socialcare_api_token');
        if (token) {
            config.headers['Authorization'] = `Bearer ${token}`;
        }

        return config;
    },
    (error) => Promise.reject(error)
);

// Response Interceptor: Penanganan Error Global & Format Respon
apiClient.interceptors.response.use(
    (response) => {
        // Mengembalikan payload data langsung jika respons berformat standar { success: true, data: ... }
        return response.data;
    },
    (error) => {
        const { response } = error;

        if (response) {
            const status = response.status;
            const message = response.data?.message || 'Terjadi kesalahan pada server.';

            // 401 Unauthorized: Sesi atau Bearer Token kedaluwarsa
            if (status === 401) {
                sessionStorage.removeItem('socialcare_api_token');
                localStorage.removeItem('socialcare_api_token');
                window.dispatchEvent(new CustomEvent('socialcare:unauthorized', {
                    detail: { message: 'Sesi autentikasi telah berakhir. Silakan login kembali.' }
                }));
            }

            // 403 Forbidden: Pelanggaran Separation of Duties (SoD) / Otorisasi Role
            if (status === 403) {
                window.dispatchEvent(new CustomEvent('socialcare:forbidden', {
                    detail: { message: message || 'Akses ditolak: Anda tidak memiliki wewenang untuk tindakan ini.' }
                }));
            }

            // 422 Validation Error: Galat validasi Form Request
            if (status === 422) {
                window.dispatchEvent(new CustomEvent('socialcare:validation-error', {
                    detail: {
                        message: message,
                        errors: response.data?.errors || {}
                    }
                }));
            }

            // 500 / 503 Server Error
            if (status >= 500) {
                window.dispatchEvent(new CustomEvent('socialcare:server-error', {
                    detail: { message: 'Layanan server sedang mengalami kendala teknis. Silakan coba sesaat lagi.' }
                }));
            }
        } else if (error.code === 'ECONNABORTED') {
            window.dispatchEvent(new CustomEvent('socialcare:network-timeout', {
                detail: { message: 'Koneksi ke server terputus karena batas waktu (timeout).' }
            }));
        }

        return Promise.reject(error);
    }
);

export default apiClient;
