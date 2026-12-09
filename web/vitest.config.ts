import { configDefaults, defineConfig } from 'vitest/config';

export default defineConfig({
    test: {
        environment: 'jsdom',
        include: ['**/*.test.tsx'],
        exclude: [...configDefaults.exclude, 'dist/**'],
    },
});
