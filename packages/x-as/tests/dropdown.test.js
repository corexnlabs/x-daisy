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

function pointerdown(el) {
    el.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true, cancelable: true }));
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

describe('headless dropdown', () => {
    it('toggles open and syncs the model from the trigger', async () => {
        const changes = [];
        const root = mount(`
            <div x-data="{ open: false }" x-as="dropdown" x-model="open">
                <button type="button" data-trigger x-as="dropdown-trigger">Account</button>
            </div>
        `);
        root.addEventListener('dropdownchange', (event) => changes.push(event.detail.open));
        await settle();

        expect(read(root, '$dropdown.open')).toBe(false);
        expect(read(root, 'open')).toBe(false);

        root.querySelector('[data-trigger]').click();
        await settle();

        expect(read(root, 'open')).toBe(true);
        expect(read(root, '$dropdown.show()')).toBe(false);
        expect(changes).toEqual([true]);

        expect(read(root, '$dropdown.toggle()')).toBe(true);
        await settle();
        expect(read(root, 'open')).toBe(false);
        expect(changes).toEqual([true, false]);
    });

    it('closes on an outside pointer and on Escape, then returns focus to the trigger', async () => {
        const root = mount(`
            <div>
                <div data-menu x-data="{ open: false }" x-as="dropdown" x-model="open">
                    <button type="button" data-trigger x-as="dropdown-trigger">Account</button>
                    <button type="button" data-item>Profile</button>
                </div>
                <button type="button" data-outside>Outside</button>
            </div>
        `);
        const menu = root.querySelector('[data-menu]');
        const trigger = root.querySelector('[data-trigger]');
        await settle();

        trigger.click();
        await settle();
        expect(read(menu, 'open')).toBe(true);

        pointerdown(root.querySelector('[data-outside]'));
        await settle();
        expect(read(menu, 'open')).toBe(false);

        trigger.click();
        await settle();
        root.querySelector('[data-item]').focus();
        keydown(menu, 'Escape');
        await settle();

        expect(read(menu, 'open')).toBe(false);
        expect(document.activeElement).toBe(trigger);
    });

    it('hides from an item without treating an inside press as outside', async () => {
        const root = mount(`
            <div x-data="{ open: false }" x-as="dropdown" x-model="open">
                <button type="button" data-trigger x-as="dropdown-trigger">Account</button>
                <button type="button" data-item @click="$dropdown.hide()">Profile</button>
            </div>
        `);
        await settle();

        root.querySelector('[data-trigger]').click();
        await settle();
        pointerdown(root.querySelector('[data-item]'));
        await settle();
        expect(read(root, 'open')).toBe(true);

        root.querySelector('[data-item]').click();
        await settle();
        expect(read(root, 'open')).toBe(false);
    });

    it('ignores a disabled trigger', async () => {
        const root = mount(`
            <div x-data="{ open: false }" x-as="dropdown" x-model="open">
                <button type="button" data-trigger x-as="dropdown-trigger" disabled>Account</button>
            </div>
        `);
        const trigger = root.querySelector('[data-trigger]');
        await settle();

        expect(read(trigger, '$dropdownTrigger.toggle()')).toBe(false);
        trigger.click();
        keydown(trigger, 'Enter');
        await settle();

        expect(read(root, 'open')).toBe(false);
        expect(read(trigger, '$dropdownTrigger.disabled')).toBe(true);
    });

    it('stays open for outside presses and Escape when dismiss is manual', async () => {
        const root = mount(`
            <div>
                <div data-menu x-data="{ open: true }" x-as="dropdown" x-model="open" dismiss="manual">
                    <button type="button" data-trigger x-as="dropdown-trigger">Account</button>
                </div>
                <button type="button" data-outside>Outside</button>
            </div>
        `);
        const menu = root.querySelector('[data-menu]');
        await settle();

        expect(read(menu, 'open')).toBe(true);
        pointerdown(root.querySelector('[data-outside]'));
        keydown(menu, 'Escape');
        await settle();
        expect(read(menu, 'open')).toBe(true);

        expect(read(menu, '$dropdown.hide()')).toBe(true);
        await settle();
        expect(read(menu, 'open')).toBe(false);
    });

    it('opens a non-button trigger from Enter', async () => {
        const root = mount(`
            <div x-data="{ open: false }" x-as="dropdown" x-model="open">
                <div tabindex="0" data-trigger x-as="dropdown-trigger">Account</div>
            </div>
        `);
        await settle();

        keydown(root.querySelector('[data-trigger]'), 'Enter');
        await settle();
        expect(read(root, 'open')).toBe(true);
    });
});
