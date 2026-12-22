import assert from 'node:assert/strict';
import { EventEmitter } from 'node:events';
import { mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import test from 'node:test';
import { xDaisy } from '../../resources/js/vite.js';

test('build and development discover icons without a Laravel application', (t) => {
    const root = mkdtempSync(join(tmpdir(), 'x-daisy-'));
    t.after(() => rmSync(root, { recursive: true, force: true }));
    const output = join(root, 'candidates.html');
    const template = join(root, 'button.blade.php');
    writeFileSync(template, '<x-ui::button icon="plus" />');
    writeFileSync(output, 'daisy-btn\n');
    const plugin = xDaisy({ root, roots: [root], output });
    plugin.configResolved();
    assert.equal(readFileSync(output, 'utf8'), 'i-tabler-plus\n');

    const watcher = Object.assign(new EventEmitter(), { add() {} });
    plugin.configureServer({ watcher });
    writeFileSync(template, '<x-ui::icon name="minus" />');
    watcher.emit('change', template);
    assert.equal(readFileSync(output, 'utf8'), 'i-tabler-minus\n');

    writeFileSync(template, '<x-ui::number-input name="units" increment-icon="arrow-up" decrement-icon="arrow-down" />');
    watcher.emit('change', template);
    assert.equal(readFileSync(output, 'utf8'), 'i-tabler-arrow-down\ni-tabler-arrow-up\n');

    rmSync(template);
    watcher.emit('unlink', template);
    assert.equal(readFileSync(output, 'utf8'), '\n');
});
