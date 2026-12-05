import { readdirSync } from 'node:fs';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

const themeStyles = readdirSync('resources/js/themes', { withFileTypes: true })
    .filter((entry) => entry.isDirectory())
    .map((entry) => `resources/js/themes/${entry.name}/theme.css`);

export default defineConfig({
    plugins: [
        laravel({
            input: [
                ...themeStyles,
                'resources/js/public/app.tsx',
                'resources/css/dashboard.css',
                'resources/js/dashboard.js',
            ],
            ssr: 'resources/js/public/ssr.tsx',
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    resolve: {
        alias: {
            '@': '/resources/js/public',
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
