import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import fs from 'node:fs';

// One CSS + JS entry per theme folder (resources/themes/{theme}/css/app.css, js/app.js).
// A site loads only its own theme's files (see partials/head.blade.php).
const themeInputs = fs.readdirSync('resources/themes', { withFileTypes: true })
    .filter((entry) => entry.isDirectory())
    .flatMap((entry) => [`resources/themes/${entry.name}/css/app.css`, `resources/themes/${entry.name}/js/app.js`])
    .filter((file) => fs.existsSync(file));

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/filament/admin/theme.css', ...themeInputs],
            refresh: ['resources/themes/**', 'Modules/**/resources/views/**'],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
