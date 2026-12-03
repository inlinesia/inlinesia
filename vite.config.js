import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/css/certificate.css', 'resources/js/app.js', 'resources/js/race.js', 'resources/js/theme-switcher.js', 'resources/js/rainbow-titles.js', 'resources/js/pointer-gradient.js', 'resources/js/preset-picker.js', 'resources/js/page-context.js'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
