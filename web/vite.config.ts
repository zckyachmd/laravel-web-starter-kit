import { defineConfig } from 'vite';

export default defineConfig({
    // public/ holds imported React screens, not files to copy untransformed.
    publicDir: false,
    build: {
        rolldownOptions: { input: ['index.html', 'workspace.html', 'profile.html', 'preferences.html'] },
        outDir: 'dist',
        emptyOutDir: true,
    },
});
