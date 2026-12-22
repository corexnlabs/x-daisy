import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { iconClassesInRoots } from './icon-source.js';

const packageRoot = fileURLToPath(new URL('../../', import.meta.url));

export function xDaisy({
    root = process.cwd(),
    roots = [resolve(root, 'resources/views'), resolve(packageRoot, 'resources/views')],
    output = resolve(root, 'storage/framework/x-daisy.html'),
} = {}) {
    function publish() {
        const source = iconClassesInRoots(roots).join('\n') + '\n';
        if (existsSync(output) && readFileSync(output, 'utf8') === source) return;
        mkdirSync(dirname(output), { recursive: true });
        writeFileSync(output, source);
    }

    return {
        name: 'x-daisy',
        enforce: 'pre',
        configResolved: publish,
        configureServer(server) {
            server.watcher.add(roots);
            const refresh = (path) => {
                if (path.endsWith('.blade.php')) publish();
            };
            for (const event of ['add', 'change', 'unlink']) server.watcher.on(event, refresh);
        },
    };
}
