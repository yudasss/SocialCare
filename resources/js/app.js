import './bootstrap';
import { createIcons, icons } from 'lucide';
import Chart from 'chart.js/auto';
import * as services from './services';
import realtimeManager from './realtimeManager';

// Expose globally for inline scripts or Alpine components
window.createIcons = createIcons;
window.lucideIcons = icons;
window.Chart = Chart;
window.SocialCare = {
    services,
    realtime: realtimeManager,
};

// Initialize Lucide icons on initial DOM load
document.addEventListener('DOMContentLoaded', () => {
    createIcons({ icons });

    // Inisialisasi Real-Time WebSocket jika elemen meta otorisasi pengguna ada
    const userMeta = document.querySelector('meta[name="auth-user"]');
    if (userMeta) {
        try {
            const userData = JSON.parse(userMeta.getAttribute('content') || '{}');
            realtimeManager.init(userData);
        } catch (e) {
            console.warn('Gagal membaca data meta autentikasi:', e);
        }
    }
});

// Re-render Lucide icons on Livewire navigation (SPA-like navigation)
document.addEventListener('livewire:navigated', () => {
    createIcons({ icons });
});

// Re-render Lucide icons when Livewire finishes a DOM mutation
document.addEventListener('livewire:init', () => {
    if (window.Livewire) {
        window.Livewire.hook('morph.updated', () => {
            createIcons({ icons });
        });
        window.Livewire.hook('commit', ({ succeed }) => {
            succeed(() => {
                queueMicrotask(() => {
                    createIcons({ icons });
                });
            });
        });
    }
});
