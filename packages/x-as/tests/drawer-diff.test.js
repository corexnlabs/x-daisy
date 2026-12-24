import Alpine from 'alpinejs';
import { afterEach, beforeAll, expect, it } from 'vitest';
import xas from '../src/index.js';

function mount(markup) {
    document.body.innerHTML = markup;
    Alpine.initTree(document.body);
    return document.body.firstElementChild;
}

beforeAll(() => {
    globalThis.Alpine = Alpine;
    Alpine.plugin(xas);
});

afterEach(() => {
    Alpine.destroyTree(document.body);
    document.body.replaceChildren();
});

it('dismisses an authored temporary drawer and leaves a pinned drawer open', () => {
    const root = mount(`
        <div x-as="drawer">
            <input data-drawer-toggle type="checkbox">
            <aside data-drawer-panel tabindex="-1">
                <button data-drawer-close hidden>Close</button>
            </aside>
        </div>
    `);
    const toggle = root.querySelector('input');
    const panel = root.querySelector('aside');
    const closer = root.querySelector('button');
    expect(panel.inert).toBe(true);
    toggle.click();
    expect(Alpine.evaluate(root, '$drawer.open')).toBe(true);
    expect(panel.inert).toBe(false);
    closer.click();
    expect(toggle.checked).toBe(false);
    expect(document.activeElement).toBe(toggle);

    toggle.style.display = 'none';
    window.dispatchEvent(new Event('resize'));
    expect(Alpine.evaluate(root, '$drawer.pinned')).toBe(true);
    expect(panel.inert).toBe(false);
    expect(closer.hidden).toBe(true);
    panel.dispatchEvent(new KeyboardEvent('keydown', { bubbles: true, key: 'Escape' }));
    expect(Alpine.evaluate(root, '$drawer.open')).toBe(true);
});

it('restores drawer attributes after a render patches the same DOM nodes', async () => {
    const root = mount(`
        <div x-as="drawer">
            <input data-drawer-toggle type="checkbox">
            <aside data-drawer-panel tabindex="-1">
                <button data-drawer-close hidden>Close</button>
            </aside>
        </div>
    `);
    const toggle = root.querySelector('input');
    const panel = root.querySelector('aside');
    const closer = root.querySelector('button');

    toggle.click();
    closer.hidden = true;
    await expect.poll(() => closer.hidden).toBe(false);
    expect(toggle.checked).toBe(true);

    closer.click();
    panel.inert = false;
    await expect.poll(() => panel.inert).toBe(true);

    toggle.style.display = 'none';
    window.dispatchEvent(new Event('resize'));
    closer.hidden = false;
    await expect.poll(() => closer.hidden).toBe(true);
    expect(panel.inert).toBe(false);
});

it('exposes normalized comparison position from an authored range', async () => {
    const root = mount(`
        <form x-as="diff">
            <input data-diff-control type="range" min="10" max="30" value="15">
        </form>
    `);
    expect(Alpine.evaluate(root, '$diff.position')).toBe(25);
    Alpine.evaluate(root, '$diff.setValue(20)');
    const field = root.querySelector('input');
    expect(field.value).toBe('20');
    expect(Alpine.evaluate(root, '$diff.position')).toBe(50);
    root.reset();
    await Promise.resolve();
    expect(Alpine.evaluate(root, '$diff.position')).toBe(25);
});
