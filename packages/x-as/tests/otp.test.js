import Alpine from 'alpinejs';
import { afterEach, beforeAll, describe, expect, it } from 'vitest';
import xas, { Host } from '../src/index.js';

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

function type(field, value) {
    field.value = value;
    field.dispatchEvent(new Event('input', { bubbles: true }));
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

describe('headless otp', () => {
    it('constrains the field and completes a full valid code', async () => {
        const completed = [];
        const root = mount(`
            <div x-data="{ code: '' }" x-as="otp" x-model="code" length="6">
                <input data-field type="text" />
            </div>
        `);
        const field = root.querySelector('[data-field]');
        root.addEventListener('complete', (event) => completed.push(event.detail));
        await settle();

        expect(field.maxLength).toBe(6);
        expect(field.pattern).toBe('[0-9]{6}');
        expect(field.inputMode).toBe('numeric');
        expect(field.autocomplete).toBe('one-time-code');
        expect(read(root, '$otp.complete')).toBe(false);

        type(field, '12345');
        await settle();
        expect(completed).toEqual([]);
        expect(read(root, 'code')).toBe('12345');

        field.setCustomValidity('incomplete');
        type(field, '123456');
        await settle();
        expect(completed).toEqual([]);
        expect(read(root, '$otp.complete')).toBe(false);

        field.setCustomValidity('');
        type(field, '123456');
        await settle();
        expect(read(root, '$otp.complete')).toBe(true);
        expect(completed).toEqual([{ value: '123456', length: 6 }]);
    });

    it('submits the closest form unless complete is cancelled', async () => {
        const root = mount(`
            <form>
                <div data-otp x-data="{ code: '' }" x-as="otp" x-model="code" auto-submit>
                    <input data-field type="text" />
                </div>
                <button type="submit">Send</button>
            </form>
        `);
        const otp = root.querySelector('[data-otp]');
        const field = root.querySelector('[data-field]');
        const submitted = [];
        root.requestSubmit = () => submitted.push('submit');
        await settle();

        type(field, '123456');
        await settle();
        expect(submitted).toEqual(['submit']);

        otp.addEventListener('complete', (event) => event.preventDefault());
        type(field, '654321');
        await settle();
        expect(submitted).toEqual(['submit']);
    });

    it('updates native constraints when length changes without adding or removing authored cells', async () => {
        const root = mount(`
            <div x-as="otp" length="1">
                <i data-otp-cell aria-hidden="true" x-bind:hidden="$otp.length < 1"></i>
                <i data-otp-cell aria-hidden="true" x-bind:hidden="$otp.length < 2"></i>
                <input type="text">
                <template data-otp-cell-template><i data-otp-cell aria-hidden="true"></i></template>
            </div>
        `);
        await settle();
        const field = root.querySelector('input');
        const cells = [...root.querySelectorAll('[data-otp-cell]')];
        const children = [...root.children];
        expect(cells[1].hidden).toBe(true);

        Host.from(root).component('otp').setLength(8);
        await settle();
        expect(cells[1].hidden).toBe(false);
        expect(field.maxLength).toBe(8);

        root.setAttribute('length', '1');
        await settle();
        expect(cells[1].hidden).toBe(true);
        expect(field.pattern).toBe('[0-9]{1}');
        expect(root.children).toHaveLength(children.length);
        children.forEach((element, index) => expect(root.children[index]).toBe(element));
    });

    it('rejects a length outside 1 to 8', async () => {
        const root = mount(`
            <div x-as="otp">
                <input type="text" />
            </div>
        `);
        await settle();
        expect(() => Host.from(root).component('otp').setLength(9)).toThrow(/length must be an integer/);
    });
});
