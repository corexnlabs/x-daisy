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

beforeAll(() => {
    globalThis.Alpine = Alpine;
    Alpine.plugin(xas);
});

afterEach(async () => {
    Alpine.destroyTree(document.body);
    document.body.replaceChildren();
    await settle();
});

describe('headless tabs', () => {
    it('selects the first enabled tab and syncs the model from the tab helper', async () => {
        const root = mount(`
            <div x-data="{ section: 'overview' }" x-as="tabs" x-model="section">
                <button type="button" data-overview x-as="tab" name="overview" @click="$tab.select()">Overview</button>
                <button type="button" data-billing x-as="tab" name="billing" disabled @click="$tab.select()">Billing</button>
                <button type="button" data-activity x-as="tab" name="activity" @click="$tab.select()">Activity</button>
                <div data-overview-panel x-as="tab-panel" name="overview"></div>
                <div data-activity-panel x-as="tab-panel" name="activity"></div>
            </div>
        `);
        await settle();

        expect(read(root, '$tabs.value')).toBe('overview');
        expect(read(root, 'section')).toBe('overview');
        expect(read(root.querySelector('[data-overview]'), '$tab.selected')).toBe(true);
        expect(read(root.querySelector('[data-overview-panel]'), '$tabPanel.selected')).toBe(true);
        expect(read(root.querySelector('[data-activity-panel]'), '$tabPanel.selected')).toBe(false);
        expect(read(root.querySelector('[data-billing]'), '$tab.select()')).toBe(false);

        root.querySelector('[data-activity]').click();
        await settle();

        expect(read(root, 'section')).toBe('activity');
        expect(read(root, '$tabs.selectedIndex')).toBe(2);
        expect(read(root, '$tabs.previousValue')).toBe('overview');
        expect(read(root.querySelector('[data-activity-panel]'), '$tabPanel.selected')).toBe(true);
        expect(read(root.querySelector('[data-overview-panel]'), '$tabPanel.selected')).toBe(false);
    });

    it('skips disabled tabs when moving to the next tab', async () => {
        const root = mount(`
            <div x-data="{ section: 'overview' }" x-as="tabs" x-model="section">
                <button type="button" x-as="tab" name="overview">Overview</button>
                <button type="button" x-as="tab" name="billing" disabled>Billing</button>
                <button type="button" x-as="tab" name="activity">Activity</button>
            </div>
        `);
        await settle();

        expect(read(root, '$tabs.next()')).toBe(true);
        await settle();
        expect(read(root, 'section')).toBe('activity');

        expect(read(root, '$tabs.next()')).toBe(true);
        await settle();
        expect(read(root, 'section')).toBe('overview');
    });

    it('follows arrow keys automatically and focuses the destination tab', async () => {
        const changes = [];
        const root = mount(`
            <div x-data="{ section: 'overview' }" x-as="tabs" x-model="section">
                <button type="button" data-overview x-as="tab" name="overview">Overview</button>
                <button type="button" data-activity x-as="tab" name="activity">Activity</button>
            </div>
        `);
        root.addEventListener('tabchange', (event) => changes.push(event.detail.value));
        await settle();

        keydown(root.querySelector('[data-overview]'), 'ArrowRight');
        await settle();

        expect(document.activeElement).toBe(root.querySelector('[data-activity]'));
        expect(read(root, 'section')).toBe('activity');
        expect(changes).toEqual(['activity']);
    });

    it('moves focus without selecting until Enter when activation is manual', async () => {
        const root = mount(`
            <div x-data="{ section: 'overview' }" x-as="tabs" x-model="section" activation="manual">
                <button type="button" data-overview x-as="tab" name="overview">Overview</button>
                <button type="button" data-activity x-as="tab" name="activity">Activity</button>
                <div data-panel x-as="tab-panel" name="activity"></div>
            </div>
        `);
        await settle();

        keydown(root.querySelector('[data-overview]'), 'ArrowRight');
        await settle();

        expect(document.activeElement).toBe(root.querySelector('[data-activity]'));
        expect(read(root, 'section')).toBe('overview');
        expect(read(root.querySelector('[data-panel]'), '$tabPanel.selected')).toBe(false);

        keydown(root.querySelector('[data-activity]'), 'Enter');
        await settle();

        expect(read(root, 'section')).toBe('activity');
        expect(read(root.querySelector('[data-panel]'), '$tabPanel.selected')).toBe(true);
    });

    it('uses vertical arrows when orientation is vertical', async () => {
        const root = mount(`
            <div x-as="tabs" orientation="vertical">
                <button type="button" data-overview x-as="tab" name="overview">Overview</button>
                <button type="button" data-activity x-as="tab" name="activity">Activity</button>
            </div>
        `);
        await settle();

        keydown(root.querySelector('[data-overview]'), 'ArrowRight');
        await settle();
        expect(read(root, '$tabs.value')).toBe('overview');

        keydown(root.querySelector('[data-overview]'), 'ArrowDown');
        await settle();
        expect(read(root, '$tabs.value')).toBe('activity');
        expect(read(root, '$tabs.orientation')).toBe('vertical');
    });
});
