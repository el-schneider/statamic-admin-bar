import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import path from 'node:path';
import { defineConfig } from 'vite-plus';

export default defineConfig({
    base: '/vendor/statamic-admin-bar/build/',
    plugins: [
        // Vitest runs Vite in serve mode, which laravel-vite-plugin refuses in CI.
        !process.env.VITEST &&
            laravel({
                input: ['resources/js/admin-bar.ts', 'resources/js/boot.ts'],
                publicDirectory: 'resources/dist',
            }),
        tailwindcss(),
        vue(),
    ],
    resolve: {
        alias: {
            '@': path.resolve(__dirname, 'resources/js'),
        },
    },
    test: {
        environment: 'happy-dom',
        include: ['resources/js/**/*.test.ts'],
    },
    lint: {
        ignorePatterns: ['vendor/**', 'node_modules/**', 'resources/dist/**'],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 120,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: ['.github/**', 'CHANGELOG.md', 'composer.json', 'vendor/**', 'resources/dist/**', 'tests/**'],
    },
});
