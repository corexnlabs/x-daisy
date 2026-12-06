import Alpine from 'alpinejs';
import { afterEach, beforeAll, describe, expect, it, vi } from 'vitest';
import xas from '../src/index.js';

async function settle() {
    await Promise.resolve();
    await Promise.resolve();
    await Alpine.nextTick();
    await Promise.resolve();
    await Promise.resolve();
}

function mount(html) {
    document.body.innerHTML = html;
    Alpine.initTree(document.body);
    return document.body.firstElementChild;
}

function read(el, expression) {
    return Alpine.evaluate(el, expression);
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

describe('headless select and option', () => {
    it('syncs selection through the model without rendering a trigger', async () => {
        const root = mount(`
            <div x-data="{ people: ['ada'] }" x-as="select" x-model="people" multiple>
                <button type="button" @click="$select.toggleOpen()" :aria-expanded="$select.open">
                    <span data-label x-text="$select.selectedOption?.label ?? 'Choose'"></span>
                </button>
                <div x-show="$select.open">
                    <button type="button" data-ada x-as="option" value="ada" label="Ada"
                        @click="$option.toggle()" :aria-selected="$option.selected">Ada</button>
                    <button type="button" data-grace x-as="option" value="grace" label="Grace"
                        @click="$option.toggle()">Grace</button>
                </div>
            </div>
        `);
        await settle();

        expect(root.querySelector('[data-label]').textContent).toBe('Ada');
        expect(read(root, '$select.values')).toEqual(['ada']);
        expect(read(root, '$select.open')).toBe(false);
        expect(root.querySelector('[data-ada]').getAttribute('aria-selected')).toBe('true');
        expect(root.querySelector('[role]')).toBeNull();

        root.querySelector('button').click();
        await settle();
        expect(read(root, '$select.open')).toBe(true);
        expect(root.querySelector('button').getAttribute('aria-expanded')).toBe('true');

        root.querySelector('[data-grace]').click();
        await settle();
        expect(read(root, 'people')).toEqual(['ada', 'grace']);
        expect(read(root, '$select.selectedCount')).toBe(2);

        root.querySelector('[data-ada]').click();
        await settle();
        expect(read(root, 'people')).toEqual(['grace']);
    });

    it('filters locally, reports matches, and emits search for manual filtering', async () => {
        const searches = [];
        const root = mount(`
            <div x-data x-as="select">
                <button type="button" x-as="option" value="ada" label="Ada Lovelace"
                    description="Platform" keywords="math"></button>
                <button type="button" x-as="option" value="grace" label="Grace Hopper"
                    keywords="compiler"></button>
            </div>
        `);
        root.addEventListener('search', (event) => searches.push(event.detail.query));
        await settle();

        read(root, "$select.search('hop')");
        await settle();

        expect(searches).toEqual(['hop']);
        expect(read(root, '$select.query')).toBe('hop');
        expect(read(root, '$select.options[0].matchesQuery')).toBe(false);
        expect(read(root, '$select.options[1].matchesQuery')).toBe(true);
        expect(read(root, "$select.options[1].matches('compiler')")).toBe(true);

        root.setAttribute('filter', 'manual');
        await settle();
        expect(read(root, '$select.filter')).toBe('manual');
    });

    it('keeps a selected record after its option element is removed', async () => {
        const root = mount(`
            <div x-data="{ owner: 'ada' }" x-as="select" x-model="owner">
                <button type="button" data-ada x-as="option" value="ada" label="Ada Lovelace"></button>
                <button type="button" x-as="option" value="grace" label="Grace Hopper"></button>
            </div>
        `);
        await settle();

        const ada = root.querySelector('[data-ada]');
        Alpine.destroyTree(ada);
        ada.remove();
        await settle();

        expect(read(root, '$select.value')).toBe('ada');
        expect(read(root, '$select.selectedOption.label')).toBe('Ada Lovelace');
        expect(read(root, '$select.selectedOption.attached')).toBe(false);
        expect(read(root, '$select.options.map(option => option.value)')).toEqual(['grace']);
    });

    it('ignores disabled options and can clear or select every enabled option', async () => {
        const root = mount(`
            <div x-data="{ people: [] }" x-as="select" x-model="people" multiple>
                <button type="button" x-as="option" value="ada" label="Ada"></button>
                <button type="button" x-as="option" value="grace" label="Grace" disabled></button>
            </div>
        `);
        await settle();

        expect(read(root, "$select.select('grace')")).toBe(false);
        expect(read(root, '$select.selectAll()')).toBe(true);
        await settle();
        expect(read(root, 'people')).toEqual(['ada']);

        expect(read(root, '$select.clear()')).toBe(true);
        await settle();
        expect(read(root, 'people')).toEqual([]);
        expect(read(root, '$select.hasSelection')).toBe(false);
    });

    it('mirrors value into an authored select control', async () => {
        const root = mount(`
            <form>
                <div x-data="{ owner: 'ada' }" x-as="select" x-model="owner" error="Choose an owner">
                    <button type="button" x-as="option" value="ada" label="Ada Lovelace"></button>
                    <button type="button" x-as="option" value="grace" label="Grace Hopper"></button>
                    <select data-control x-as="select-control" name="owner"></select>
                </div>
            </form>
        `);
        await settle();

        const control = root.querySelector('[data-control]');
        expect([...control.options].map((option) => [option.value, option.textContent])).toEqual([
            ['ada', 'Ada Lovelace'],
            ['grace', 'Grace Hopper'],
        ]);
        expect(control.value).toBe('ada');
        expect(new FormData(root).get('owner')).toBe('ada');
        expect(control.validationMessage).toBe('Choose an owner');
        expect(read(root.querySelector('[x-as=select]'), '$select.invalid')).toBe(true);

        control.value = 'grace';
        control.dispatchEvent(new Event('change', { bubbles: true }));
        await settle();

        expect(read(root.querySelector('[x-as=select]'), 'owner')).toBe('grace');
        expect(read(root.querySelector('[x-as=select]'), '$select.value')).toBe('grace');
    });

    it('uses a native select host as its own form control', async () => {
        const warn = vi.spyOn(console, 'warn').mockImplementation(() => {});
        const root = mount(`
            <form>
                <select x-data="{ status: 'draft' }" x-as="select" x-model="status" name="status">
                    <option x-as="option" value="draft">Draft</option>
                    <option x-as="option" value="draft">Duplicate</option>
                    <option x-as="option" value="released">Released</option>
                </select>
            </form>
        `);
        await settle();

        expect(root.querySelector('select').value).toBe('draft');
        expect(warn).toHaveBeenCalled();
        expect(read(root.querySelector('select'), '$select.length')).toBe(2);

        read(root.querySelector('select'), "$select.select('released')");
        await settle();
        expect(root.querySelector('select').value).toBe('released');
        expect(read(root.querySelector('select'), 'status')).toBe('released');
        warn.mockRestore();
    });
});
