import Alpine from 'alpinejs';
import { afterEach, beforeAll, describe, expect, it } from 'vitest';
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

describe('headless input', () => {
    it('mirrors the model onto the field and clears it', async () => {
        const root = mount(`
            <div x-data="{ name: 'Ada' }" x-as="input" x-model="name">
                <input data-field type="text" />
            </div>
        `);
        const field = root.querySelector('[data-field]');
        const changes = [];
        field.addEventListener('change', () => changes.push(field.value));
        await settle();

        expect(field.value).toBe('Ada');
        expect(read(root, '$input.value')).toBe('Ada');

        field.value = 'Grace';
        field.dispatchEvent(new Event('input', { bubbles: true }));
        await settle();
        expect(read(root, 'name')).toBe('Grace');

        expect(read(root, '$input.clear()')).toBe(true);
        await settle();
        expect(field.value).toBe('');
        expect(read(root, 'name')).toBe('');
        expect(changes).toEqual(['']);
    });

    it('refuses to clear a disabled or read-only field', async () => {
        const root = mount(`
            <div x-data="{ name: 'Ada' }" x-as="input" x-model="name">
                <input data-field type="text" disabled />
            </div>
        `);
        await settle();

        expect(read(root, '$input.clear()')).toBe(false);
        expect(read(root, 'name')).toBe('Ada');

        const field = root.querySelector('[data-field]');
        field.disabled = false;
        field.readOnly = true;
        expect(read(root, '$input.clear()')).toBe(false);
        expect(field.value).toBe('Ada');
    });

    it('applies a custom error and clears it again', async () => {
        const root = mount(`
            <div x-data="{ name: '' }" x-as="input" x-model="name" error="Name is required">
                <input data-field type="text" />
            </div>
        `);
        const field = root.querySelector('[data-field]');
        await settle();

        expect(read(root, '$input.invalid')).toBe(true);
        expect(read(root, '$input.errorMessage')).toBe('Name is required');
        expect(field.validationMessage).toBe('Name is required');
        expect(field.getAttribute('aria-invalid')).toBe('true');
        field.focus();
        expect(read(root, '$input.showError()')).toBe(false);
        expect(document.activeElement).toBe(field);

        root.setAttribute('error', 'false');
        await settle();
        expect(read(root, '$input.invalid')).toBe(false);
        expect(read(root, '$input.errorMessage')).toBe('');
        expect(field.validationMessage).toBe('');
        expect(field.hasAttribute('aria-invalid')).toBe(false);
    });

    it('clears a textarea descendant', async () => {
        const root = mount(`
            <div x-data="{ bio: 'Hello' }" x-as="input" x-model="bio">
                <textarea data-field></textarea>
            </div>
        `);
        const field = root.querySelector('[data-field]');
        await settle();

        expect(field.value).toBe('Hello');
        expect(read(root, '$input.clear()')).toBe(true);
        await settle();
        expect(field.value).toBe('');
        expect(read(root, 'bio')).toBe('');
    });

    it('clears a select descendant', async () => {
        const root = mount(`
            <div x-data="{ owner: 'ada' }" x-as="input" x-model="owner">
                <select data-field>
                    <option value="">Choose</option>
                    <option value="ada">Ada</option>
                </select>
            </div>
        `);
        const field = root.querySelector('[data-field]');
        await settle();

        expect(field.value).toBe('ada');
        expect(read(root, '$input.clear()')).toBe(true);
        await settle();
        expect(field.value).toBe('');
        expect(read(root, 'owner')).toBe('');
    });

    it('treats a textarea host as the field', async () => {
        const root = mount(`<textarea x-data="{ bio: 'Hello' }" x-as="input" x-model="bio"></textarea>`);
        await settle();

        expect(root.value).toBe('Hello');
        expect(read(root, '$input.clear()')).toBe(true);
        await settle();
        expect(root.value).toBe('');
        expect(read(root, 'bio')).toBe('');
    });

    it('marks a true error invalid without a custom message', async () => {
        const root = mount(`
            <div x-as="input" error="true">
                <input data-field type="text" />
            </div>
        `);
        const field = root.querySelector('[data-field]');
        await settle();

        expect(read(root, '$input.invalid')).toBe(true);
        expect(read(root, '$input.errorMessage')).toBe('');
        expect(field.validationMessage).toBe('');
        expect(field.getAttribute('aria-invalid')).toBe('true');
    });
});
