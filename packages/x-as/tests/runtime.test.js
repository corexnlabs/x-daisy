import Alpine from 'alpinejs';
import { afterEach, beforeAll, describe, expect, it } from 'vitest';
import xas, { Host } from '../src/index.js';

async function settle() {
    await Promise.resolve();
    await Promise.resolve();
    await Alpine.nextTick();
    await Promise.resolve();
}

function mount(html) {
    document.body.innerHTML = html;
    Alpine.initTree(document.body);
    return document.body.firstElementChild;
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

describe('x-as runtime', () => {
    it('exposes the default namespace, $host attributes, and no generated markup', async () => {
        const root = mount(`
            <div x-data x-as="select" count="2" multiple>
                <span x-text="$host.count + ':' + $select.multiple"></span>
            </div>
        `);
        await settle();

        expect(root.querySelector('span').textContent).toBe('2:true');
        expect(root.className).toBe('');
        expect(root.getAttribute('aria-expanded')).toBeNull();
        expect(root.querySelector('[data-x-as-generated]')).toBeNull();
    });

    it('accepts array specs, object configs, and an explicit namespace', async () => {
        const named = mount(`
            <div x-data x-as="select:picker">
                <span x-text="String(picker.open)"></span>
            </div>
        `);
        await settle();
        expect(named.querySelector('span').textContent).toBe('false');

        Alpine.destroyTree(document.body);
        document.body.replaceChildren();

        const configured = mount(`
            <div x-data x-as="{ select: { enabled: true } }"></div>
        `);
        await settle();
        expect(Host.from(configured).component('select').config).toEqual({ enabled: true });

        Alpine.destroyTree(document.body);
        document.body.replaceChildren();

        const listed = mount(`<div x-data x-as="['select']"></div>`);
        await settle();
        expect(Host.from(listed).component('select')).toBeTruthy();
    });

    it('omits namespaces when every behavior is unscoped', async () => {
        const root = mount(`<div x-data x-as.unscoped="select" count="2"></div>`);
        await settle();

        const names = new Set((root._x_dataStack ?? []).flatMap((scope) => Object.keys(scope ?? {})));
        expect(names.has('$select')).toBe(false);
        expect(names.has('$host')).toBe(false);
        expect(Host.from(root).component('select')).toBeTruthy();
    });

    it('rejects unknown names, bad namespaces, and duplicate attachments', () => {
        expect(() => mount(`<div x-data x-as="missing"></div>`)).toThrow(
            "Component 'missing' is not registered.",
        );
        Alpine.destroyTree(document.body);
        document.body.replaceChildren();

        expect(() => mount(`<div x-data x-as="select:1picker"></div>`)).toThrow(
            "x-as namespace '1picker' must be a valid JavaScript identifier.",
        );
        Alpine.destroyTree(document.body);
        document.body.replaceChildren();

        expect(() => mount(`<div x-data x-as="['select', 'select']"></div>`)).toThrow(
            "x-as component 'select' cannot be attached more than once.",
        );
    });

    it('destroys the behavior when Alpine destroys the host', async () => {
        const root = mount(`<div x-data x-as="select"></div>`);
        await settle();
        expect(Host.from(root)).toBeTruthy();

        Alpine.destroyTree(root);
        expect(Host.from(root)).toBeNull();
    });
});
