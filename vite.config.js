import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/frontend.js'],
            refresh: [
                'resources/views/frontend/**/*.blade.php',
                'resources/views/errors/**/*.blade.php',
                'resources/views/vendor/auth/**/*.blade.php',
            ],
        }),
        tailwindcss(),
    ],
});
