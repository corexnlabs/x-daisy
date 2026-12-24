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
    it('closes the native panel silently when the mounted tree is destroyed', async () => {
        const changes = [];
        const root = mount(`
            <div x-as="dialog">
                <button type="button" x-as="dialog-trigger">Open</button>
                <dialog x-as="dialog-panel"></dialog>
            </div>
        `);
        const panel = root.querySelector('dialog');
        root.addEventListener('dialogchange', (event) => changes.push(event.detail.open));
        await settle();

        root.querySelector('button').click();
        expect(panel.open).toBe(true);
        Alpine.destroyTree(root);
        await settle();

        expect(panel.open).toBe(false);
        expect(changes).toEqual([true]);
    });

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

    it('stacks open dialogs and escape closes only the front one', async () => {
        const root = mount(`
            <div data-outer x-data x-as="dialog">
                <button type="button" data-outer-trigger x-as="dialog-trigger">Edit</button>
                <dialog data-outer-panel x-as="dialog-panel">
                    <div data-inner x-data x-as="dialog">
                        <button type="button" data-inner-trigger x-as="dialog-trigger">Confirm</button>
                        <dialog data-inner-panel x-as="dialog-panel">
                            <div data-top x-data x-as="dialog">
                                <button type="button" data-top-trigger x-as="dialog-trigger">Again</button>
                                <dialog data-top-panel x-as="dialog-panel"></dialog>
                            </div>
                        </dialog>
                    </div>
                </dialog>
            </div>
        `);
        const outerPanel = root.querySelector('[data-outer-panel]');
        const inner = root.querySelector('[data-inner]');
        const innerPanel = root.querySelector('[data-inner-panel]');
        const topPanel = root.querySelector('[data-top-panel]');
        await settle();

        root.querySelector('[data-outer-trigger]').click();
        await settle();
        root.querySelector('[data-inner-trigger]').click();
        await settle();

        expect(outerPanel.dataset.depth).toBe('0');
        expect(outerPanel.dataset.behind).toBe('1');
        expect(outerPanel.style.getPropertyValue('--x-dialog-behind')).toBe('1');
        expect(read(root, '$dialog.depth')).toBe(0);
        expect(read(root, '$dialog.behind')).toBe(1);
        expect(innerPanel.dataset.depth).toBe('1');
        expect(innerPanel.dataset.behind).toBe('0');
        expect(read(inner, '$dialog.depth')).toBe(1);
        expect(read(inner, '$dialog.behind')).toBe(0);

        root.querySelector('[data-top-trigger]').click();
        await settle();

        expect(outerPanel.dataset.depth).toBe('0');
        expect(outerPanel.dataset.behind).toBe('2');
        expect(innerPanel.dataset.depth).toBe('1');
        expect(innerPanel.dataset.behind).toBe('1');
        expect(topPanel.dataset.depth).toBe('2');
        expect(topPanel.dataset.behind).toBe('0');
        expect(topPanel.style.getPropertyValue('--x-dialog-behind')).toBe('0');

        keydown(topPanel, 'Escape');
        await settle();

        expect(topPanel.open).toBe(false);
        expect(topPanel.dataset.behind).toBeUndefined();
        expect(innerPanel.open).toBe(true);
        expect(innerPanel.dataset.behind).toBe('0');
        expect(outerPanel.open).toBe(true);
        expect(outerPanel.dataset.behind).toBe('1');
    });

    it('closing a nested dialog leaves the parent model open', async () => {
        const root = mount(`
            <div data-outer x-data="{ open: false }" x-as="dialog" x-model="open">
                <button type="button" data-outer-trigger x-as="dialog-trigger">Edit</button>
                <dialog data-outer-panel x-as="dialog-panel">
                    <div data-inner x-data x-as="dialog">
                        <button type="button" data-inner-trigger x-as="dialog-trigger">Confirm</button>
                        <dialog data-inner-panel x-as="dialog-panel">
                            <button type="button" data-save @click="$dialog.close()">Close</button>
                        </dialog>
                    </div>
                </dialog>
            </div>
        `);
        await settle();

        root.querySelector('[data-outer-trigger]').click();
        await settle();
        root.querySelector('[data-inner-trigger]').click();
        await settle();
        root.querySelector('[data-save]').click();
        await settle();

        expect(read(root, 'open')).toBe(true);
        expect(root.querySelector('[data-outer-panel]').open).toBe(true);
        expect(root.querySelector('[data-inner-panel]').open).toBe(false);
        expect(root.querySelector('[data-outer-panel]').dataset.behind).toBe('0');
    });

    it('keeps stacked dialogs open when the front dialog dismiss is manual', async () => {
        const root = mount(`
            <div data-outer x-data x-as="dialog">
                <button type="button" data-outer-trigger x-as="dialog-trigger">Edit</button>
                <dialog data-outer-panel x-as="dialog-panel">
                    <div data-inner x-data x-as="dialog" dismiss="manual">
                        <button type="button" data-inner-trigger x-as="dialog-trigger">Confirm</button>
                        <dialog data-inner-panel x-as="dialog-panel"></dialog>
                    </div>
                </dialog>
            </div>
        `);
        await settle();

        root.querySelector('[data-outer-trigger]').click();
        await settle();
        root.querySelector('[data-inner-trigger]').click();
        await settle();
        keydown(root.querySelector('[data-inner-panel]'), 'Escape');
        await settle();

        expect(read(root, '$dialog.open')).toBe(true);
        expect(read(root.querySelector('[data-inner]'), '$dialog.open')).toBe(true);
        expect(root.querySelector('[data-outer-panel]').dataset.behind).toBe('1');
        expect(root.querySelector('[data-inner-panel]').dataset.behind).toBe('0');
    });
});
