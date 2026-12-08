import { defineConfig } from 'vite';

export default defineConfig({
    build: {
        rolldownOptions: { input: ['index.html', 'profile.html'] },
        outDir: 'dist',
        emptyOutDir: true,
    },
});
