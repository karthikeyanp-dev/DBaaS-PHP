import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

// The website's CSS and script; the editor's own (editor.*), and the canvas's, for the page in the editor's iframe
// (BUILD-PLAN.md, architecture 2). Visitors get only site.css and site.ts.
// Built files go to public/build and up to the host with the release; the host never runs Node.
export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/site.css',
                'resources/js/site.ts',
                'resources/css/editor.css',
                'resources/js/editor.ts',
                'resources/css/canvas.css',
                'resources/js/canvas.ts',
            ],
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
