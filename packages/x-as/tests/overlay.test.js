import Alpine from 'alpinejs';
import { afterAll, afterEach, beforeAll, describe, expect, it } from 'vitest';
import xas from '../src/index.js';

const originalWidth = window.innerWidth;
const originalHeight = window.innerHeight;

function resize(width, height = window.innerHeight) {
    Object.defineProperty(window, 'innerWidth', { configurable: true, value: width });
    Object.defineProperty(window, 'innerHeight', { configurable: true, value: height });
    window.dispatchEvent(new Event('resize'));
}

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

function submit(form) {
    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
}

beforeAll(() => {
    resize(1280, 800);
    globalThis.Alpine = Alpine;
    Alpine.plugin(xas);
});

afterEach(async () => {
    Alpine.destroyTree(document.body);
    document.body.replaceChildren();
    resize(1280, 800);
    await settle();
});

afterAll(() => {
    resize(originalWidth, originalHeight);
    delete globalThis.Alpine;
});

describe('headless overlay', () => {
    it('closes the native panel silently when the mounted tree is destroyed', async () => {
        const changes = [];
        const root = mount(`
            <div x-as="overlay" mode="dialog">
                <button type="button" x-as="overlay-trigger">Open</button>
                <dialog x-as="overlay-panel"></dialog>
            </div>
        `);
        const panel = root.querySelector('dialog');
        root.addEventListener('overlaychange', (event) => changes.push(event.detail.open));
        await settle();

        root.querySelector('button').click();
        expect(panel.open).toBe(true);
        Alpine.destroyTree(root);
        await settle();

        expect(panel.open).toBe(false);
        expect(changes).toEqual([true]);
    });

    it('uses a dropdown on a wide viewport', async () => {
        const changes = [];
        const root = mount(`
            <div>
                <div data-overlay x-data="{ open: false }" x-as="overlay" x-model="open">
                    <button type="button" data-trigger x-as="overlay-trigger">Filters</button>
                    <button type="button" data-item>Active</button>
                    <dialog data-panel x-as="overlay-panel"></dialog>
                </div>
                <button type="button" data-outside>Outside</button>
            </div>
        `);
        const overlay = root.querySelector('[data-overlay]');
        const trigger = root.querySelector('[data-trigger]');
        const panel = root.querySelector('[data-panel]');
        overlay.addEventListener('overlaychange', (event) => changes.push(event.detail));
        await settle();

        expect(read(overlay, '$overlay.presentation')).toBe('dropdown');
        expect(read(overlay, '$overlay.breakpoint')).toBe('lg');
        trigger.click();
        await settle();

        expect(read(overlay, 'open')).toBe(true);
        expect(panel.open).toBe(false);
        expect(changes).toEqual([{ open: true, presentation: 'dropdown', returnValue: '' }]);

        pointerdown(root.querySelector('[data-item]'));
        await settle();
        expect(read(overlay, 'open')).toBe(true);

        pointerdown(root.querySelector('[data-outside]'));
        await settle();
        expect(read(overlay, 'open')).toBe(false);
        expect(panel.open).toBe(false);

        keydown(trigger, 'Enter');
        await settle();
        expect(read(overlay, 'open')).toBe(true);

        root.querySelector('[data-item]').focus();
        keydown(overlay, 'Escape');
        await settle();
        expect(read(overlay, 'open')).toBe(false);
        expect(document.activeElement).toBe(trigger);
        expect(changes.at(-1)).toEqual({ open: false, presentation: 'dropdown', returnValue: '' });
    });

    it('uses a dialog below the breakpoint', async () => {
        resize(500, 800);
        const root = mount(`
            <div x-data="{ open: false }" x-as="overlay" x-model="open">
                <button type="button" data-trigger x-as="overlay-trigger">Filters</button>
                <dialog data-panel x-as="overlay-panel">
                    <button type="button" data-item>Active</button>
                    <form method="dialog" data-backdrop>
                        <button type="submit">close</button>
                    </form>
                </dialog>
            </div>
        `);
        const trigger = root.querySelector('[data-trigger]');
        const panel = root.querySelector('[data-panel]');
        await settle();

        expect(read(root, '$overlay.presentation')).toBe('dialog');
        trigger.click();
        await settle();
        expect(read(root, 'open')).toBe(true);
        expect(panel.open).toBe(true);

        root.querySelector('[data-item]').focus();
        keydown(panel, 'Escape');
        await settle();
        expect(read(root, 'open')).toBe(false);
        expect(panel.open).toBe(false);
        expect(document.activeElement).toBe(trigger);

        trigger.click();
        await settle();
        submit(root.querySelector('[data-backdrop]'));
        await settle();
        expect(read(root, 'open')).toBe(false);
        expect(panel.open).toBe(false);

        trigger.click();
        await settle();
        expect(read(root, "$overlay.close('apply')")).toBe(true);
        await settle();
        expect(read(root, 'open')).toBe(false);
        expect(read(root, '$overlay.returnValue')).toBe('apply');
    });

    it('keeps open while a resize swaps the native dialog', async () => {
        const changes = [];
        const presentations = [];
        const overlay = mount(`
            <div data-overlay x-data="{ open: false }" x-as="overlay" x-model="open">
                <button type="button" data-trigger x-as="overlay-trigger">Filters</button>
                <dialog data-panel x-as="overlay-panel"></dialog>
            </div>
        `);
        const panel = overlay.querySelector('[data-panel]');
        overlay.addEventListener('overlaychange', (event) => changes.push(event.detail.open));
        overlay.addEventListener('presentationchange', (event) => presentations.push(event.detail));
        await settle();

        overlay.querySelector('[data-trigger]').click();
        await settle();
        expect(read(overlay, '$overlay.presentation')).toBe('dropdown');
        expect(panel.open).toBe(false);

        resize(500, 800);
        await settle();
        expect(read(overlay, 'open')).toBe(true);
        expect(read(overlay, '$overlay.presentation')).toBe('dialog');
        expect(panel.open).toBe(true);
        expect(changes).toEqual([true]);
        expect(presentations).toEqual([{ oldPresentation: 'dropdown', newPresentation: 'dialog' }]);

        resize(1280, 800);
        await settle();
        expect(read(overlay, 'open')).toBe(true);
        expect(read(overlay, '$overlay.presentation')).toBe('dropdown');
        expect(panel.open).toBe(false);
        expect(changes).toEqual([true]);
        expect(presentations).toEqual([
            { oldPresentation: 'dropdown', newPresentation: 'dialog' },
            { oldPresentation: 'dialog', newPresentation: 'dropdown' },
        ]);
    });

    it('keeps a forced mode and honors a pixel breakpoint', async () => {
        const dialogOverlay = mount(`
            <div data-overlay x-data="{ open: false }" x-as="overlay" x-model="open" mode="dialog">
                <button type="button" data-trigger x-as="overlay-trigger">Filters</button>
                <dialog data-panel x-as="overlay-panel"></dialog>
            </div>
        `);
        await settle();
        expect(read(dialogOverlay, '$overlay.mode')).toBe('dialog');
        expect(read(dialogOverlay, '$overlay.presentation')).toBe('dialog');

        dialogOverlay.querySelector('[data-trigger]').click();
        await settle();
        expect(read(dialogOverlay, "$overlay.mode = 'dropdown'")).toBe('dropdown');
        await settle();
        expect(read(dialogOverlay, 'open')).toBe(true);
        expect(read(dialogOverlay, '$overlay.presentation')).toBe('dropdown');
        expect(dialogOverlay.querySelector('[data-panel]').open).toBe(false);

        Alpine.destroyTree(document.body);
        document.body.replaceChildren();
        resize(500, 800);
        await settle();

        const dropdownOverlay = mount(`
            <div data-overlay x-data="{ open: false }" x-as="overlay" mode="dropdown">
                <button type="button" data-trigger x-as="overlay-trigger">Filters</button>
                <dialog data-panel x-as="overlay-panel"></dialog>
            </div>
        `);
        await settle();
        expect(read(dropdownOverlay, '$overlay.presentation')).toBe('dropdown');
        dropdownOverlay.querySelector('[data-trigger]').click();
        await settle();
        expect(read(dropdownOverlay, '$overlay.open')).toBe(true);
        expect(dropdownOverlay.querySelector('[data-panel]').open).toBe(false);

        Alpine.destroyTree(document.body);
        document.body.replaceChildren();
        resize(900, 800);
        await settle();

        const breakpointOverlay = mount(`
            <div data-overlay x-data="{ open: false }" x-as="overlay" breakpoint="800">
                <button type="button" data-trigger x-as="overlay-trigger">Filters</button>
                <dialog x-as="overlay-panel"></dialog>
            </div>
        `);
        await settle();
        expect(read(breakpointOverlay, '$overlay.presentation')).toBe('dropdown');

        resize(700, 800);
        await settle();
        expect(read(breakpointOverlay, '$overlay.breakpoint')).toBe('800');
        expect(read(breakpointOverlay, '$overlay.presentation')).toBe('dialog');
    });

    it('ignores outside click, Escape, and the backdrop when dismiss is manual', async () => {
        const root = mount(`
            <div>
                <div data-overlay x-data="{ open: true }" x-as="overlay" x-model="open" dismiss="manual">
                    <button type="button" data-trigger x-as="overlay-trigger">Filters</button>
                    <dialog data-panel x-as="overlay-panel">
                        <form method="dialog" data-backdrop>
                            <button type="submit">close</button>
                        </form>
                    </dialog>
                </div>
                <button type="button" data-outside>Outside</button>
            </div>
        `);
        const overlay = root.querySelector('[data-overlay]');
        const panel = root.querySelector('[data-panel]');
        await settle();

        expect(read(overlay, '$overlay.presentation')).toBe('dropdown');
        expect(read(overlay, 'open')).toBe(true);
        pointerdown(root.querySelector('[data-outside]'));
        keydown(overlay, 'Escape');
        await settle();
        expect(read(overlay, 'open')).toBe(true);
        expect(panel.open).toBe(false);

        resize(500, 800);
        await settle();
        expect(read(overlay, '$overlay.presentation')).toBe('dialog');
        expect(read(overlay, 'open')).toBe(true);
        expect(panel.open).toBe(true);
        keydown(panel, 'Escape');
        submit(root.querySelector('[data-backdrop]'));
        await settle();
        expect(read(overlay, 'open')).toBe(true);
        expect(panel.open).toBe(true);

        expect(read(overlay, "$overlay.close('cancel')")).toBe(true);
        await settle();
        expect(read(overlay, 'open')).toBe(false);
        expect(read(overlay, '$overlay.returnValue')).toBe('cancel');
    });

    it('anchors one dialog for both presentations', async () => {
        const rect = (top, bottom) => ({
            x: 10,
            y: top,
            left: 10,
            top,
            right: 210,
            bottom,
            width: 200,
            height: bottom - top,
            toJSON() { return this; },
        });
        const root = mount(`
            <div>
                <div data-overlay x-as="overlay" mode="dropdown">
                    <button type="button" data-trigger x-as="overlay-trigger">Open</button>
                    <dialog data-panel x-as="overlay-panel" anchored>
                        <span data-item>Ada</span>
                    </dialog>
                </div>
                <button type="button" data-outside>Outside</button>
            </div>
        `);
        const overlay = root.querySelector('[data-overlay]');
        const panel = overlay.querySelector('[data-panel]');
        const trigger = overlay.querySelector('[data-trigger]');
        trigger.getBoundingClientRect = () => rect(20, 60);
        panel.getBoundingClientRect = () => rect(64, 164);
        await settle();

        trigger.click();
        await settle();
        expect(read(overlay, '$overlay.open')).toBe(true);
        expect(read(overlay, '$overlay.presentation')).toBe('dropdown');
        expect(panel.open).toBe(true);
        expect(panel.style.position).toBe('fixed');
        expect(panel.style.width).toBe('200px');
        expect(panel.style.left).toBe('10px');
        expect(panel.style.top).toBe('64px');

        trigger.getBoundingClientRect = () => rect(700, 740);
        window.dispatchEvent(new Event('resize'));
        expect(panel.style.top).toBe('596px');

        pointerdown(root.querySelector('[data-outside]'));
        await settle();
        expect(read(overlay, '$overlay.open')).toBe(false);
        expect(panel.open).toBe(false);
        expect(panel.style.position).toBe('');

        trigger.getBoundingClientRect = () => rect(20, 60);
        trigger.click();
        await settle();
        overlay.setAttribute('mode', 'dialog');
        await settle();
        expect(read(overlay, '$overlay.presentation')).toBe('dialog');
        expect(read(overlay, '$overlay.open')).toBe(true);
        expect(panel.open).toBe(true);
        expect(panel.style.position).toBe('');
        expect(panel.querySelector('[data-item]')).not.toBeNull();

        overlay.setAttribute('mode', 'dropdown');
        await settle();
        expect(read(overlay, '$overlay.presentation')).toBe('dropdown');
        expect(read(overlay, '$overlay.open')).toBe(true);
        expect(panel.open).toBe(true);
        expect(panel.style.position).toBe('fixed');
        expect(panel.querySelector('[data-item]')).not.toBeNull();
    });

    it('keeps an anchored dialog open when its swap close event arrives late', async () => {
        const overlay = mount(`
            <div data-overlay x-as="overlay" mode="dropdown">
                <button type="button" data-trigger x-as="overlay-trigger">Open</button>
                <dialog data-panel x-as="overlay-panel" anchored>
                    <span data-item>Ada</span>
                </dialog>
            </div>
        `);
        const panel = overlay.querySelector('[data-panel]');
        await settle();
        overlay.querySelector('[data-trigger]').click();
        await settle();

        panel.close = () => {
            panel.open = false;
            queueMicrotask(() => panel.dispatchEvent(new Event('close')));
        };

        overlay.setAttribute('mode', 'dialog');
        await settle();
        expect(read(overlay, '$overlay.open')).toBe(true);
        expect(read(overlay, '$overlay.presentation')).toBe('dialog');
        expect(panel.open).toBe(true);
        expect(panel.querySelector('[data-item]')).not.toBeNull();
    });
});
