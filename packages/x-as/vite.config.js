import { defineConfig } from 'vite';

export default defineConfig({
    build: {
        lib: {
            entry: { index: 'src/index.js', calendar: 'src/calendar.js' },
            name: 'xAs',
            formats: ['es', 'cjs'],
            fileName: (format, entryName) => format === 'es' ? entryName + '.js' : entryName + '.cjs',
        },
        rollupOptions: {
            external: (id) => id === 'alpinejs' || id.startsWith('@zag-js/') || id === '@internationalized/date',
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
