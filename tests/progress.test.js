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

describe('headless progress', () => {
    it('reflects a bound value onto a progress element', async () => {
        const root = mount(`
            <progress x-data="{ amount: 40 }" x-as="progress" x-model="amount" max="50"></progress>
        `);
        await settle();

        expect(read(root, '$progress.value')).toBe(40);
        expect(read(root, '$progress.max')).toBe(50);
        expect(read(root, '$progress.determinate')).toBe(true);
        expect(read(root, '$progress.percentage')).toBe(80);
        expect(root.value).toBe(40);
        expect(root.max).toBe(50);

        read(root, 'amount = 200');
        await settle();
        expect(read(root, '$progress.percentage')).toBe(100);
        expect(root.value).toBe(200);
    });

    it('is indeterminate when the value is missing', async () => {
        const root = mount(`
            <div>
                <progress data-bar x-data="{ amount: null }" x-as="progress" x-model="amount"></progress>
                <div data-radial x-data="{ amount: null }" x-as="progress" x-model="amount"></div>
            </div>
        `);
        const bar = root.querySelector('[data-bar]');
        const radial = root.querySelector('[data-radial]');
        await settle();

        expect(read(bar, '$progress.determinate')).toBe(false);
        expect(read(bar, '$progress.percentage')).toBe(null);
        expect(bar.hasAttribute('value')).toBe(false);
        expect(read(radial, '$progress.percentage')).toBe(null);
        expect(radial.hasAttribute('value')).toBe(false);

        read(bar, 'amount = 0');
        await settle();
        expect(read(bar, '$progress.determinate')).toBe(true);
        expect(read(bar, '$progress.percentage')).toBe(0);
        expect(bar.value).toBe(0);
    });
});
