import Alpine from 'alpinejs';
import { afterEach, beforeAll, expect, it } from 'vitest';
import xas from '../src/index.js';
import { hexToHsl, hslToHex, normalizeHex } from '../src/components/color-picker/color-value.js';

async function settle() {
    await Alpine.nextTick();
    await new Promise((resolve) => setTimeout(resolve, 5));
    await Alpine.nextTick();
}

function mount(html) {
    document.body.innerHTML = html;
    Alpine.initTree(document.body);
    return document.body.firstElementChild;
}

const read = (element, expression) => Alpine.evaluate(element, expression);

function edit(control, value, type = 'input') {
    control.value = value;
    control.dispatchEvent(new Event(type, { bubbles: true }));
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

it('accepts short and full hex and round-trips HSL', () => {
    expect(normalizeHex('  ABC  ')).toBe('#aabbcc');
    expect(normalizeHex('#Aa000C')).toBe('#aa000c');
    for (const invalid of ['', '#12', '#01234567', 'rgb(0 0 0)', '##fff', null]) {
        expect(normalizeHex(invalid)).toBeNull();
    }
    for (const color of ['#ff0000', '#00ff00', '#0000ff', '#006789', '#6366f1', '#ffffff', '#000000']) {
        expect(hslToHex(hexToHsl(color))).toBe(color);
    }
    expect(hexToHsl('#777777', 123).hue).toBe(123);
});

it('previews slider input, commits on change, and preserves canonical form and model values', async () => {
    const form = mount(`
        <form x-data="{ accent: '#ff0000' }">
            <div x-as="color-picker" data-color-picker data-color-inline x-model="accent">
                <input type="hidden" name="accent" data-color-picker-value value="#ff0000">
                <input type="text" data-color-picker-hex x-bind:value="$colorPicker.hex">
                <input type="range" min="0" max="360" data-color-picker-channel="hue">
            </div>
        </form>
    `);
    const host = form.firstElementChild;
    const hex = host.querySelector('[data-color-picker-hex]');
    const hue = host.querySelector('[type=range]');
    const events = [];
    host.addEventListener('change', (event) => events.push(event.detail));
    await settle();

    edit(hue, '120');
    expect(read(host, '$colorPicker.draft')).toBe('#00ff00');
    expect(new FormData(form).get('accent')).toBe('#ff0000');
    edit(hue, '120', 'change');
    expect(events).toEqual(['#00ff00']);
    expect(read(host, 'accent')).toBe('#00ff00');

    edit(hex, '#12');
    expect(hex.checkValidity()).toBe(false);
    expect(new FormData(form).get('accent')).toBe('#00ff00');
    edit(hex, '#DEF');
    expect(hex.checkValidity()).toBe(true);
    expect(new FormData(form).get('accent')).toBe('#ddeeff');
    expect(hex.value).toBe('#DEF');
    await settle();

    read(host, "accent = '#112233'");
    await settle();
    expect(hex.value).toBe('#112233');
    expect(new FormData(form).get('accent')).toBe('#112233');
    expect(events).toEqual(['#00ff00', '#ddeeff']);
    form.reset();
    await settle();
    expect(read(host, 'accent')).toBe('#ff0000');
    expect(new FormData(form).get('accent')).toBe('#ff0000');
});

it('applies or discards overlay drafts without inserting, removing, or moving any nodes', async () => {
    const host = mount(`
        <div x-as="color-picker" data-color-picker>
            <input type="hidden" data-color-picker-value>
            <div x-as="overlay" mode="dialog" data-color-picker-overlay>
                <button type="button" x-as="overlay-trigger">Color</button>
                <dialog x-as="overlay-panel">
                    <input type="text" data-color-picker-hex x-bind:value="$colorPicker.hex">
                </dialog>
            </div>
        </div>
    `);
    const trigger = host.querySelector('button');
    const hex = host.querySelector('[data-color-picker-hex]');
    const nodes = [];
    const changes = [];
    const observer = new MutationObserver((records) => nodes.push(...records));
    observer.observe(host, { subtree: true, childList: true });
    host.addEventListener('change', (event) => changes.push(event.detail));
    await settle();

    trigger.click();
    await settle();
    expect(document.activeElement).toBe(hex);
    expect(read(host, "$colorPicker.choose('#fc0')")).toBe(true);
    expect(read(host, '$colorPicker.draft')).toBe('#ffcc00');
    expect(read(host, '$colorPicker.value')).toBe('#6366f1');
    expect(read(host, '$colorPicker.cancel()')).toBe(true);
    expect(document.activeElement).toBe(trigger);

    trigger.click();
    await settle();
    expect(hex.value).toBe('#6366f1');
    edit(hex, '#x');
    expect(read(host, '$colorPicker.apply()')).toBe(false);
    expect(read(host, '$colorPicker.open')).toBe(true);
    edit(hex, '#123');
    expect(read(host, '$colorPicker.apply()')).toBe(true);
    expect(changes).toEqual(['#112233']);
    expect(document.activeElement).toBe(trigger);
    host.querySelector('[data-color-picker-value]').setAttribute('value', '#000000');
    await settle();
    expect(host.querySelector('[data-color-picker-value]').value).toBe('#112233');
    await settle();
    expect(nodes).toEqual([]);
    observer.disconnect();

    Alpine.destroyTree(host);
    trigger.click();
    expect(host.querySelector('dialog').open).toBe(false);
});
