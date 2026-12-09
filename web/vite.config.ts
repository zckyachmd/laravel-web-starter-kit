import { defineConfig } from 'vite';

export default defineConfig({
    build: {
        rolldownOptions: { input: ['index.html', 'workspace.html', 'profile.html', 'preferences.html'] },
        outDir: 'dist',
        emptyOutDir: true,
    },
});
