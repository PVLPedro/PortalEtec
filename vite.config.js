import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/choices.css', // <-- Adicione esta linha aqui
                'resources/js/app.js',
            ],
            refresh: true,
        }),
    ],
});