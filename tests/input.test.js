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

    it('only shows a native constraint error after a check and preserves authored accessibility', async () => {
        const root = mount(`
            <div x-as="input" data-input-feedback>
                <label for="fallback" data-input-label>Booking reference</label>
                <div data-input-shell><input id="reference" aria-invalid="grammar" aria-describedby="hint" required></div>
                <p id="guide" data-input-description>Use the booking reference</p>
                <p id="error" data-input-error-message></p>
            </div>
        `);
        const field = root.querySelector('input');
        await settle();

        expect(root.querySelector('label').htmlFor).toBe('reference');
        expect(field.getAttribute('aria-describedby')).toBe('hint guide');
        expect(read(root, '$input.errorVisible')).toBe(false);
        expect(read(root, '$input.checkValidity()')).toBe(false);
        expect(document.activeElement).not.toBe(field);
        expect(read(root, '$input.errorVisible')).toBe(true);
        expect(read(root, '$input.validationMessage')).toBe(field.validationMessage);
        expect(field.getAttribute('aria-describedby')).toBe('hint guide error');
        expect(field.getAttribute('aria-invalid')).toBe('true');

        field.value = 'AB1234';
        field.dispatchEvent(new Event('input', { bubbles: true }));
        expect(read(root, '$input.errorVisible')).toBe(false);
        expect(field.getAttribute('aria-invalid')).toBe('grammar');
        expect(field.getAttribute('aria-describedby')).toBe('hint guide');
    });

    it('synchronizes the native value and clears transient feedback on form reset', async () => {
        const form = mount(`
            <form>
                <div x-as="input" data-input-feedback x-data="{ booking: 'AB1234' }" x-model="booking">
                    <div data-input-shell><input data-input-control required value="AB1234"></div>
                </div>
            </form>
        `);
        const root = form.firstElementChild;
        const field = root.querySelector('input');
        await settle();
        expect(read(root, '$input.clear({ focus: true })')).toBe(true);
        expect(document.activeElement).toBe(field);
        expect(read(root, '$input.reportValidity()')).toBe(false);
        expect(read(root, '$input.errorVisible')).toBe(true);

        form.reset();
        await settle();
        expect(read(root, 'booking')).toBe('AB1234');
        expect(read(root, '$input.errorVisible')).toBe(false);

        root.setAttribute('error', 'Reserved reference');
        await settle();
        form.reset();
        await settle();
        expect(read(root, '$input.errorVisible')).toBe(true);
        expect(field.validationMessage).toBe('Reserved reference');
    });

    it('reconnects an authored replacement and leaves an accessory control untouched', async () => {
        const root = mount(`
            <div x-data="{ code: 'ABC' }" x-as="input" data-input-feedback x-model="code" error="Reserved reference">
                <label for="generated-id" data-input-label>Reference</label>
                <div data-input-shell>
                    <div data-input-accessory><input value="Accessory"></div>
                    <input data-main aria-invalid="true" data-input-initial-invalid
                        aria-describedby="existing new-error" data-input-initial-error="new-error">
                </div>
                <p id="new-error" data-input-error-message></p>
            </div>
        `);
        await settle();
        const old = root.querySelector('[data-main]');
        expect(old.id).toBe('generated-id');
        expect(old.value).toBe('ABC');
        expect(old.validationMessage).toBe('Reserved reference');
        expect(old.getAttribute('aria-describedby')).toBe('existing new-error');

        const replacement = document.createElement('input');
        replacement.id = 'authored-id';
        replacement.setCustomValidity('Own validation');
        old.replaceWith(replacement);
        await settle();

        expect(root.querySelector('[data-input-accessory] input').value).toBe('Accessory');
        expect(root.querySelector('label').htmlFor).toBe('authored-id');
        expect(replacement.value).toBe('ABC');
        expect(replacement.validationMessage).toBe('Own validation');
        expect(old.hasAttribute('id')).toBe(false);
        expect(old.hasAttribute('aria-invalid')).toBe(false);
        expect(old.validationMessage).toBe('');
        expect(old.getAttribute('aria-describedby')).toBe('existing');

        root.removeAttribute('error');
        await settle();
        expect(replacement.validationMessage).toBe('Own validation');
    });

    it.each(['textarea', 'select'])('preserves the shared %s explicit error contract', async (tag) => {
        const root = mount(`<div x-as="input"><${tag} required></${tag}></div>`);
        const field = root.firstElementChild;
        await settle();
        expect(read(root, '$input.checkValidity()')).toBe(false);
        expect(read(root, '$input.invalid')).toBe(false);
        expect(field.hasAttribute('aria-invalid')).toBe(false);
    });
});
