import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { VitePWA } from 'vite-plugin-pwa';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            refresh: true,
        }),
        inertia({ ssr: false }),
        react({ compiler: true }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
        }),
        // Laravel serves pages from "/" but assets from "/build/". The service worker
        // must sit at the root to cover the whole app.
        VitePWA({
            outDir: 'public',
            base: '/',
            buildBase: '/build/',
            scope: '/',
            registerType: 'autoUpdate',
            injectRegister: false,
            // public/manifest.webmanifest is a plain file, so it also works in development.
            manifest: false,
            workbox: {
                // Static files only. Pages and Inertia responses carry staff
                // information, so nothing from Laravel is ever cached.
                globDirectory: 'public',
                // Only for signing and for the PDF report, so it is not stored on every phone.
                globIgnores: [
                    '**/{sign-pdf,action-plan-pdf,attendance-pdf,pdf-sheet,pdf-text}-*.js',
                ],
                globPatterns: [
                    'build/assets/*.{js,css}',
                    'build/assets/inter-latin-wght*.woff2',
                    'offline.html',
                    'favicon.svg',
                ],
                navigateFallback: null,
                skipWaiting: true,
                clientsClaim: true,
                cleanupOutdatedCaches: true,
                runtimeCaching: [
                    {
                        urlPattern: ({ request }) =>
                            request.mode === 'navigate',
                        handler: 'NetworkOnly',
                        options: {
                            precacheFallback: { fallbackURL: 'offline.html' },
                        },
                    },
                ],
            },
        }),
    ]),
    server: {
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/vendor/**',
            ],
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'tailwind.config.js',
            'resources/js/actions/**',
            'resources/js/components/ui/*',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
        ],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            '.github/**',
            'composer.json',
            'resources/js/components/ui/*',
            'resources/views/mail/*',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
});
