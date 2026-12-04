import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

/**
 * Konfigurasi Koneksi WebSocket Laravel Reverb & Pusher
 */
const echoConfig = {
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY || 'socialcare-reverb-key',
    wsHost: import.meta.env.VITE_REVERB_HOST || window.location.hostname,
    wsPort: Number(import.meta.env.VITE_REVERB_PORT || 8080),
    wssPort: Number(import.meta.env.VITE_REVERB_PORT || 8080),
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
    authorizer: (channel) => {
        return {
            authorize: (socketId, callback) => {
                const token = sessionStorage.getItem('socialcare_api_token') || localStorage.getItem('socialcare_api_token');
                const headers = {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
                };
                if (token) {
                    headers['Authorization'] = `Bearer ${token}`;
                }

                window.axios.post('/broadcasting/auth', {
                    socket_id: socketId,
                    channel_name: channel.name
                }, { headers })
                .then(response => {
                    callback(null, response.data);
                })
                .catch(error => {
                    callback(error);
                });
            }
        };
    },
};

let echoInstance = null;

export const getEcho = () => {
    if (!echoInstance) {
        try {
            echoInstance = new Echo(echoConfig);
            window.Echo = echoInstance;
        } catch (e) {
            console.warn('Inisialisasi WebSocket Echo ditunda:', e);
            return null;
        }
    }
    return echoInstance;
};

export default getEcho;
