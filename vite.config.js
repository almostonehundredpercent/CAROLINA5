import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { fileURLToPath, URL } from 'node:url';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    resolve: { alias: { '@': fileURLToPath(new URL('./resources/js', import.meta.url)) } },
    plugins: [
        react(),
        laravel({
            input: ['resources/css/app.css', 'resources/css/status-badge.css', 'resources/css/home.css', 'resources/js/components/ui/demo.tsx', 'resources/js/theme-transition.js', 'resources/js/admin/carolina-area-chart.js', 'resources/js/admin/bookings.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
