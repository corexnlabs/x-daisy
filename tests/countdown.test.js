import Alpine from 'alpinejs';
import { afterEach, beforeAll, describe, expect, it } from 'vitest';
import xas, { splitCountdown } from '../src/index.js';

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

describe('headless countdown', () => {
    it('splits digits and separator runs', () => {
        expect(splitCountdown('12:34')).toEqual([
            { type: 'digit', value: '1' },
            { type: 'digit', value: '2' },
            { type: 'text', value: ':' },
            { type: 'digit', value: '3' },
            { type: 'digit', value: '4' },
        ]);
        expect(splitCountdown('12 - 34')).toEqual([
            { type: 'digit', value: '1' },
            { type: 'digit', value: '2' },
            { type: 'text', value: ' - ' },
            { type: 'digit', value: '3' },
            { type: 'digit', value: '4' },
        ]);
    });

    it('follows the model and the value attribute', async () => {
        const root = mount(`
            <div>
                <span data-clock x-data="{ clock: '12:34' }" x-as="countdown" x-model="clock"></span>
                <span data-fixed x-as="countdown" value="01:02"></span>
            </div>
        `);
        const clock = root.querySelector('[data-clock]');
        const fixed = root.querySelector('[data-fixed]');
        await settle();

        expect(read(clock, '$countdown.parts')).toEqual(splitCountdown('12:34'));
        expect(read(fixed, '$countdown.value')).toBe('01:02');
        expect(read(fixed, '$countdown.parts')).toEqual(splitCountdown('01:02'));

        read(clock, "clock = '09:59'");
        await settle();
        expect(read(clock, '$countdown.parts')).toEqual(splitCountdown('09:59'));
    });
});
