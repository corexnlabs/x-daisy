import assert from 'node:assert/strict';
import { EventEmitter } from 'node:events';
import { mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import test from 'node:test';
import { iconClassesIn } from '../../resources/js/icon-source.js';
import { xDaisy } from '../../resources/js/vite.js';

test('icon discovery matches complete dotted component names', () => {
    const source = [
        '<x-ui::input icon="search" />',
        '<x-ui::input.tags icon-start="tag" />',
        '<x-ui::picker.date icon-end="calendar-event" />',
        '<x-ui::picker.date.preset icon="ignored" />',
        '<x-ui::input.unknown icon="ignored" />',
        '<x-ui::input-number icon="ignored" />',
        '<x-ui::pickerXdate icon="ignored" />',
    ].join('\n');

    assert.deepEqual(iconClassesIn(source), ['i-tabler-calendar-event', 'i-tabler-search', 'i-tabler-tag']);
});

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

    writeFileSync(template, '<x-ui::input.number name="units" increment-icon="arrow-up" decrement-icon="arrow-down" />');
    watcher.emit('change', template);
    assert.equal(readFileSync(output, 'utf8'), 'i-tabler-arrow-down\ni-tabler-arrow-up\n');

    rmSync(template);
    watcher.emit('unlink', template);
    assert.equal(readFileSync(output, 'utf8'), '\n');
});
