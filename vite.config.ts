import { writeFileSync } from 'node:fs';
import { join } from 'node:path';
import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { defineConfig, type Plugin } from 'vite';

// Built files carry their content in their name, so browsers may keep them for a year. They skip PHP, so the folder's
// own rules send that and nosniff (BUILD-PLAN.md, "The same headers for cached files"). Vite empties public/build on
// every build, so the build writes the rules itself.
const BUILD_RULES = `# Written by the build (vite.config.ts). Files here never change: a new version gets a new name.
Options -Indexes

<IfModule mod_headers.c>
    Header set Cache-Control "public, max-age=31536000, immutable"
    Header set X-Content-Type-Options "nosniff"
</IfModule>
`;

function buildFolderRules(): Plugin {
    return {
        name: 'build-folder-rules',
        apply: 'build',
        writeBundle(options) {
            if (options.dir !== undefined) writeFileSync(join(options.dir, '.htaccess'), BUILD_RULES);
        },
    };
}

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
        buildFolderRules(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**', '**/.local/**', '**/vendor/**'],
        },
    },
});
