import { defineConfig } from 'vite';

export default defineConfig({
    root: 'web',
    build: {
        outDir: 'dist',
        emptyOutDir: true,
        rollupOptions: {
            input: 'main.tsx',
        },
    },
});
