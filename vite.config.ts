import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

// The website's CSS and script. The editor gets its own entry points, stylesheet and bundle (BUILD-PLAN.md, 2).
// Built files go to public/build and up to the host with the release; the host never runs Node.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/site.css', 'resources/js/site.ts'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**', '**/.local/**', '**/vendor/**'],
        },
    },
});
