import Alpine from 'alpinejs';
import { afterEach, beforeAll, describe, expect, it, vi } from 'vitest';
import xas from '../src/index.js';

function mount(attributes = '') {
    document.body.innerHTML = `
        <span x-data x-as="tooltip">
            <button type="button" data-tooltip-trigger aria-describedby="hint" ${attributes}>Help</button>
            <span data-tooltip-content hidden>More information</span>
        </span>
    `;
    const root = document.body.firstElementChild;
    Alpine.initTree(root);
    return {
        root,
        trigger: root.querySelector('[data-tooltip-trigger]'),
        content: root.querySelector('[data-tooltip-content]'),
    };
}

function pointer(element, type, pointerType = 'mouse') {
    element.dispatchEvent(new PointerEvent(type, { pointerType }));
}

beforeAll(() => {
    globalThis.Alpine = Alpine;
    Alpine.plugin(xas);
});

afterEach(() => {
    Alpine.destroyTree(document.body);
    document.body.replaceChildren();
    vi.useRealTimers();
});

describe('headless tooltip', () => {
    it('links the real trigger and restores only its own description on teardown', () => {
        const { root, trigger, content } = mount();
        expect(content.id).not.toBe('');
        expect(content.getAttribute('role')).toBe('tooltip');
        expect(trigger.getAttribute('aria-describedby')).toBe('hint ' + content.id);
        expect(root.hasAttribute('aria-describedby')).toBe(false);

        trigger.setAttribute('aria-describedby', trigger.getAttribute('aria-describedby') + ' later');
        Alpine.destroyTree(root);

        expect(trigger.getAttribute('aria-describedby')).toBe('hint later');
        expect(content.id).toBe('');
        expect(content.hidden).toBe(true);
    });

    it('stays open over the bubble and closes after the pointer leaves', () => {
        vi.useFakeTimers();
        const { root, trigger, content } = mount();
        pointer(trigger, 'pointerenter');
        expect(Alpine.evaluate(root, '$tooltip.open')).toBe(true);
        expect(content.hidden).toBe(false);

        pointer(trigger, 'pointerleave');
        vi.advanceTimersByTime(60);
        pointer(content, 'pointerenter');
        vi.advanceTimersByTime(200);
        expect(content.hidden).toBe(false);

        pointer(content, 'pointerleave');
        vi.advanceTimersByTime(200);
        expect(content.hidden).toBe(true);
        expect(root.hasAttribute('data-tooltip-open')).toBe(false);
    });

    it('dismisses on Escape without moving focus or delivering that key to the dialog', () => {
        const { root, trigger, content } = mount();
        const onKey = vi.fn();
        root.addEventListener('keydown', onKey);
        trigger.focus();
        expect(content.hidden).toBe(false);

        const escape = new KeyboardEvent('keydown', { key: 'Escape', bubbles: true, cancelable: true });
        trigger.dispatchEvent(escape);
        expect(escape.defaultPrevented).toBe(true);
        expect(onKey).not.toHaveBeenCalled();
        expect(document.activeElement).toBe(trigger);
        expect(content.hidden).toBe(true);

        pointer(trigger, 'pointerenter');
        expect(content.hidden).toBe(true);
        pointer(trigger, 'pointerleave');
        trigger.blur();
        trigger.focus();
        expect(content.hidden).toBe(false);
    });

    it('ignores touch hover and preserves the trigger click', () => {
        const { trigger, content } = mount();
        const onClick = vi.fn();
        trigger.addEventListener('click', onClick);

        pointer(trigger, 'pointerenter', 'touch');
        trigger.click();

        expect(onClick).toHaveBeenCalledOnce();
        expect(content.hidden).toBe(true);
    });

    it('links a replacement trigger and keeps the original markup usable after teardown', async () => {
        const { root, trigger, content } = mount();
        const replacement = document.createElement('button');
        replacement.setAttribute('data-tooltip-trigger', '');
        replacement.setAttribute('aria-describedby', 'other');
        trigger.replaceWith(replacement);
        await new Promise(resolve => setTimeout(resolve, 0));

        expect(trigger.getAttribute('aria-describedby')).toBe('hint');
        expect(replacement.getAttribute('aria-describedby')).toBe('other ' + content.id);
        pointer(replacement, 'pointerenter');
        expect(content.hidden).toBe(false);

        Alpine.destroyTree(root);
        expect(replacement.getAttribute('aria-describedby')).toBe('other');
        expect(content.hidden).toBe(true);
    });
});
