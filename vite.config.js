import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: [
                'resources/views/**',
                'app/Modules/**/resources/views/**',
                'app/Modules/**/routes/**',
            ],
        }),
    ],
    server: {
        // Vite berjalan di container "node" (docker compose --profile dev).
        host: '0.0.0.0',
        port: 5173,
        strictPort: true,
        hmr: { host: 'localhost' },
        watch: { usePolling: true },
    },
});
