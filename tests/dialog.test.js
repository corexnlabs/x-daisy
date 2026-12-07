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

function keydown(el, key) {
    el.dispatchEvent(new KeyboardEvent('keydown', { key, bubbles: true, cancelable: true }));
}

function submit(form) {
    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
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

describe('headless dialog', () => {
    it('opens from the trigger and syncs the model', async () => {
        const changes = [];
        const root = mount(`
            <div x-data="{ open: false }" x-as="dialog" x-model="open">
                <button type="button" data-trigger x-as="dialog-trigger">Edit</button>
                <dialog data-panel x-as="dialog-panel"></dialog>
            </div>
        `);
        root.addEventListener('dialogchange', (event) => changes.push(event.detail.open));
        await settle();

        expect(read(root, '$dialog.open')).toBe(false);
        root.querySelector('[data-trigger]').click();
        await settle();

        expect(read(root, 'open')).toBe(true);
        expect(root.querySelector('[data-panel]').open).toBe(true);
        expect(read(root, '$dialog.show()')).toBe(false);
        expect(changes).toEqual([true]);
    });

    it('stores the return value when close is given one', async () => {
        const changes = [];
        const root = mount(`
            <div x-data="{ open: false }" x-as="dialog" x-model="open">
                <button type="button" data-trigger x-as="dialog-trigger">Edit</button>
                <dialog x-as="dialog-panel">
                    <button type="button" data-save @click="$dialog.close('save')">Save</button>
                </dialog>
            </div>
        `);
        root.addEventListener('dialogchange', (event) => changes.push(event.detail));
        await settle();

        root.querySelector('[data-trigger]').click();
        await settle();
        root.querySelector('[data-save]').click();
        await settle();

        expect(read(root, 'open')).toBe(false);
        expect(read(root, '$dialog.returnValue')).toBe('save');
        expect(root.querySelector('dialog').open).toBe(false);
        expect(changes.at(-1)).toEqual({ open: false, returnValue: 'save' });
    });

    it('closes on Escape and returns focus to the trigger', async () => {
        const root = mount(`
            <div x-data="{ open: false }" x-as="dialog" x-model="open">
                <button type="button" data-trigger x-as="dialog-trigger">Edit</button>
                <dialog x-as="dialog-panel">
                    <button type="button" data-item>Name</button>
                </dialog>
            </div>
        `);
        const trigger = root.querySelector('[data-trigger]');
        await settle();

        trigger.click();
        await settle();
        root.querySelector('[data-item]').focus();
        keydown(root.querySelector('dialog'), 'Escape');
        await settle();

        expect(read(root, 'open')).toBe(false);
        expect(document.activeElement).toBe(trigger);
    });

    it('closes when a dialog-method form is submitted', async () => {
        const root = mount(`
            <div x-data="{ open: false }" x-as="dialog" x-model="open">
                <button type="button" data-trigger x-as="dialog-trigger">Edit</button>
                <dialog x-as="dialog-panel">
                    <form method="dialog" data-backdrop>
                        <button type="submit">close</button>
                    </form>
                </dialog>
            </div>
        `);
        await settle();

        root.querySelector('[data-trigger]').click();
        await settle();
        submit(root.querySelector('[data-backdrop]'));
        await settle();

        expect(read(root, 'open')).toBe(false);
        expect(root.querySelector('dialog').open).toBe(false);
    });

    it('ignores a disabled trigger', async () => {
        const root = mount(`
            <div x-data="{ open: false }" x-as="dialog" x-model="open">
                <button type="button" data-trigger x-as="dialog-trigger" disabled>Edit</button>
                <dialog x-as="dialog-panel"></dialog>
            </div>
        `);
        const trigger = root.querySelector('[data-trigger]');
        await settle();

        expect(read(trigger, '$dialogTrigger.show()')).toBe(false);
        trigger.click();
        keydown(trigger, 'Enter');
        await settle();

        expect(read(root, 'open')).toBe(false);
        expect(read(trigger, '$dialogTrigger.disabled')).toBe(true);
    });

    it('stays open for Escape and backdrop submit when dismiss is manual', async () => {
        const root = mount(`
            <div x-data="{ open: true }" x-as="dialog" x-model="open" dismiss="manual">
                <button type="button" data-trigger x-as="dialog-trigger">Edit</button>
                <dialog x-as="dialog-panel">
                    <form method="dialog" data-backdrop>
                        <button type="submit">close</button>
                    </form>
                </dialog>
            </div>
        `);
        await settle();

        expect(read(root, 'open')).toBe(true);
        keydown(root.querySelector('dialog'), 'Escape');
        submit(root.querySelector('[data-backdrop]'));
        await settle();
        expect(read(root, 'open')).toBe(true);
        expect(root.querySelector('dialog').open).toBe(true);

        expect(read(root, "$dialog.close('cancel')")).toBe(true);
        await settle();
        expect(read(root, 'open')).toBe(false);
        expect(read(root, '$dialog.returnValue')).toBe('cancel');
    });
});
