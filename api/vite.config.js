import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            hotFile: 'public/hot',
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/pages/auth/factors.js',
                'resources/js/pages/auth/passkey-sign-in.js',
                'resources/js/pages/auth/login-challenge.js',
                'resources/js/pages/auth/verify-email.js',
                'resources/js/pages/auth/confirm-password.js',
                'resources/js/pages/auth/password-recovery.js',
                'resources/js/pages/auth/entry.js',
                'resources/css/layouts/admin.css',
                'resources/css/layouts/public.css',
                'resources/css/layouts/auth.css',
                'resources/js/layouts/auth.js',
                'resources/css/pages/public/home.css',
                'resources/js/layouts/admin.js',
                'resources/css/pages/workspace/dashboard.css',
                'resources/css/pages/admin/users.css',
                'resources/js/react-users-pilot.js',
                'resources/js/workspace-react.js',
                'resources/js/profile-react.js',
                'resources/js/preferences-react.js',
                'resources/css/pages/account/layout.css',
                'resources/css/pages/account/authenticator.css',
                'resources/css/pages/account/profile.css',
                'resources/css/pages/account/preferences.css',
                'resources/js/pages/account/recovery-codes.js',
                'resources/css/pages/workspace/listings.css',
                'resources/js/pages/workspace/listings.js',
                'resources/js/pages/workspace/shell-preview.js',
                'resources/css/pages/design-system/index.css',
                'resources/js/pages/design-system/index.js',
            ],
            refresh: ['resources/views/**'],
        }),
        tailwindcss(),
    ],
    server: {
        fs: {
            allow: [fileURLToPath(new URL('.', import.meta.url)), fileURLToPath(new URL('../web/', import.meta.url))],
        },
        watch: {
            ignored: ['storage/framework/views/**'],
        },
    },
});
