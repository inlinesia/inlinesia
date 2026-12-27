import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/css/certificate.css', 'resources/js/app.js', 'resources/js/race.js', 'resources/js/theme-switcher.js', 'resources/js/rainbow-titles.js', 'resources/js/pointer-gradient.js', 'resources/js/preset-picker.js', 'resources/js/page-context.js', 'resources/js/react/home.jsx'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        react(),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
