import { defineConfig } from 'vite';

export default defineConfig({
    build: {
        lib: {
            entry: 'src/index.js',
            name: 'xAs',
            formats: ['es', 'cjs'],
            fileName: (format) => (format === 'es' ? 'index.js' : 'index.cjs'),
        },
        rollupOptions: {
            external: ['alpinejs'],
            output: {
                exports: 'named',
            },
        },
    },
    test: {
        include: ['tests/**/*.test.js'],
        environment: 'happy-dom',
        restoreMocks: true,
    },
});
