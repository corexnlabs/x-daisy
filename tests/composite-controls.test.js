import Alpine from 'alpinejs';
import { afterEach, beforeAll, expect, it } from 'vitest';
import xas from '../src/index.js';

async function settle() {
    await Alpine.nextTick();
    await new Promise((resolve) => setTimeout(resolve, 5));
    await Alpine.nextTick();
}

function mount(html) {
    document.body.innerHTML = html;
    Alpine.initTree(document.body);
    return document.body.firstElementChild;
}

const evaluate = (element, expression) => Alpine.evaluate(element, expression);

function observeStructure(element) {
    const changes = [];
    const observer = new MutationObserver((records) => changes.push(...records));
    observer.observe(element, { childList: true, subtree: true });
    return { changes, disconnect: () => observer.disconnect() };
}

beforeAll(() => {
    globalThis.Alpine = Alpine;
    Alpine.plugin(xas);
});

afterEach(async () => {
    Alpine.destroyTree(document.body);
    document.body.replaceChildren();
    await settle();
});

it('steps a consumer number input, commits a number, and resets its native default', async () => {
    const form = mount(`
        <form x-data="{ amount: 1.25 }">
            <div x-as="number-input" x-model="amount">
                <input type="number" name="weight" value="1.25" min="0.25" max="1.5" step="0.25" required>
            </div>
        </form>
    `);
    const host = form.firstElementChild;
    const field = host.firstElementChild;
    const records = [];
    const observer = new MutationObserver((changes) => records.push(...changes));
    observer.observe(host, { subtree: true, childList: true });
    const inputs = [];
    field.addEventListener('input', () => inputs.push(field.value));
    await settle();

    expect(evaluate(host, '$input.increment()')).toBe(true);
    expect(evaluate(host, '$input.canIncrement')).toBe(false);
    expect(evaluate(host, 'amount')).toBe(1.5);
    expect(new FormData(form).get('weight')).toBe('1.5');
    expect(inputs).toEqual(['1.5']);

    field.value = '';
    field.dispatchEvent(new Event('input', { bubbles: true }));
    expect(evaluate(host, 'amount')).toBe(null);
    form.reset();
    await settle();
    expect(evaluate(host, 'amount')).toBe(1.25);
    expect(records).toEqual([]);
    observer.disconnect();
});

it('keeps repeater row identity across a deletion and keyed external replacement without rendering elements', async () => {
    const form = mount(`
        <form x-data="{ items: [{ id: 'a', name: 'A' }, { id: 'b', name: 'B' }, { id: 'c', name: 'C' }] }">
            <fieldset x-as="repeater" x-model="items" data-repeater-row-key="id"
                data-repeater-name="items" data-repeater-min="1" data-repeater-max="3" data-repeater-default='{"name":""}'>
                <button type="button" data-repeater-add>Add</button>
            </fieldset>
        </form>
    `);
    const host = form.firstElementChild;
    const structure = observeStructure(host);
    const changes = [];
    host.addEventListener('change', (event) => changes.push(event.detail));
    await settle();
    const [first, second, third] = evaluate(host, '$repeater.rows.map(row => row.key)');
    expect(evaluate(host, '$repeater.add()')).toBe(false);
    expect(evaluate(host, `$repeater.remove(${second})`)).toBe(true);
    expect(evaluate(host, '$repeater.rows.map(row => row.key)')).toEqual([first, third]);
    expect(evaluate(host, "$repeater.fieldName(1, 'name')")).toBe('items[1][name]');

    await settle();
    evaluate(host, "items = [{ id: 'c', name: 'Edited' }, { id: 'a', name: 'A' }]");
    await settle();
    expect(evaluate(host, '$repeater.rows.map(row => row.key)')).toEqual([third, first]);
    expect(evaluate(host, '$repeater.rows[0].data.name')).toBe('Edited');
    expect(changes).toHaveLength(1);
    form.reset();
    await settle();
    expect(evaluate(host, 'items.map(row => row.name)')).toEqual(['A', 'B', 'C']);
    expect(structure.changes).toEqual([]);
    structure.disconnect();
});

it('previews a pointer resize and commits only on release, with keyboard clamps and cleanup', async () => {
    const host = mount(`
        <div x-as="resizable" x-data="{ split: 40 }" x-model="split"
            data-resizable-min="20" data-resizable-max="80" data-resizable-step="5">
            <section id="primary" data-resizable-panel></section>
            <div role="separator" tabindex="0" data-resizable-handle></div>
            <section data-resizable-panel></section>
        </div>
    `);
    const handle = host.children[1];
    host.getBoundingClientRect = () => ({ width: 224 });
    handle.getBoundingClientRect = () => ({ width: 24 });
    const changes = [];
    const structure = observeStructure(host);
    host.addEventListener('resize-end', (event) => changes.push(event.detail.value));
    const pointer = (type, x) => handle.dispatchEvent(new PointerEvent(type, {
        pointerId: 1, clientX: x, button: 0, isPrimary: true, bubbles: true, cancelable: true,
    }));
    const key = (key) => handle.dispatchEvent(new KeyboardEvent('keydown', { key, bubbles: true, cancelable: true }));
    await settle();

    pointer('pointerdown', 80);
    pointer('pointermove', 100);
    expect(evaluate(host, '$resizable.position')).toBe(50);
    expect(evaluate(host, 'split')).toBe(40);
    pointer('pointerup', 100);
    expect(evaluate(host, 'split')).toBe(50);
    key('End');
    expect(evaluate(host, 'split')).toBe(80);
    key('ArrowRight');
    expect(changes).toEqual([50, 80]);
    pointer('pointerdown', 160);
    pointer('pointermove', 120);
    pointer('pointercancel', 120);
    expect(evaluate(host, '$resizable.position')).toBe(80);

    Alpine.destroyTree(host);
    key('Home');
    expect(changes).toEqual([50, 80]);
    expect(structure.changes).toEqual([]);
    structure.disconnect();
});

it('does not step a readonly field or a field with step any', async () => {
    const host = mount('<div x-as="number-input"><input type="number" value="2" step="any"></div>');
    await settle();
    expect(evaluate(host, '$input.increment()')).toBe(false);
    host.firstElementChild.step = '1';
    host.firstElementChild.readOnly = true;
    expect(evaluate(host, '$input.decrement()')).toBe(false);
});

it('creates ordered tags without creating DOM, validates the editor, and resets the array', async () => {
    const form = mount(`
        <form x-data="{ topics: ['Blade'] }">
            <div x-as="tags-input" x-model="topics" data-tags-max="3" data-tags-required="Enter a tag.">
                <input type="text">
            </div>
        </form>
    `);
    const host = form.firstElementChild;
    const editor = host.firstElementChild;
    const records = [];
    const observer = new MutationObserver((changes) => records.push(...changes));
    observer.observe(host, { subtree: true, childList: true });
    const inputs = [];
    host.addEventListener('change', (event) => inputs.push(event.detail));
    await settle();

    editor.value = 'Blade, Alpine, Livewire, Laravel';
    editor.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
    expect(evaluate(host, 'topics')).toEqual(['Blade', 'Alpine', 'Livewire']);
    expect(editor.value).toBe('Laravel');
    expect(inputs).toEqual([['Blade', 'Alpine', 'Livewire']]);

    evaluate(host, '$tagsInput.clear()');
    expect(editor.checkValidity()).toBe(false);
    await settle();
    form.reset();
    await settle();
    expect(evaluate(host, 'topics')).toEqual(['Blade']);
    expect(editor.checkValidity()).toBe(true);
    expect(records).toEqual([]);
    observer.disconnect();
});
