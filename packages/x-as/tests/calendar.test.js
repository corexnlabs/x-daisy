import Alpine from 'alpinejs';
import { afterEach, beforeAll, describe, expect, it } from 'vitest';
import xas from '../src/calendar.js';
import { Host } from '../src/host.js';
import { formatCalendarValue, parseCalendarValue, presetDates, todayDate } from '../src/components/calendar/value.js';

async function settle() {
    await Promise.resolve();
    await Promise.resolve();
    await Alpine.nextTick();
    await Promise.resolve();
}

function mount(markup) {
    document.body.innerHTML = markup;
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

describe('calendar', () => {
    it('validates canonical values and calculates named presets across boundaries', () => {
        expect(parseCalendarValue('2024-02-29', 'single').valid).toBe(true);
        expect(parseCalendarValue('2026-02-29', 'single').valid).toBe(false);
        expect(parseCalendarValue('2026-06-02/2026-06-01', 'range').valid).toBe(false);
        expect(presetDates('previous-week', todayDate('2026-01-05'), 1).map(String))
            .toEqual(['2025-12-29', '2026-01-04']);
        expect(presetDates('previous-month', todayDate('2026-01-05'), 1).map(String))
            .toEqual(['2025-12-01', '2025-12-31']);
    });

    it('commits completed ranges to the Alpine model and form with one event pair', async () => {
        const form = mount(`<form x-data="{ period: '2026-08-10/2026-08-12' }">
            <div x-as="calendar" x-model="period" selection="range" min="2026-08-01" today="2026-08-13">
                <input data-calendar-control hidden name="period">
                <button x-as="date-preset" preset="last-3-days">Preset</button>
            </div>
        </form>`);
        const host = form.firstElementChild;
        const changes = [];
        for (const type of ['input', 'change']) {
            form.addEventListener(type, (event) => changes.push([type, event.detail]));
        }
        await settle();
        const calendar = Host.from(host).component('calendar');

        calendar.pickDay('2026-08-14');
        expect(new FormData(form).get('period')).toBe('2026-08-10/2026-08-12');
        expect(Alpine.evaluate(form, 'period')).toBe('2026-08-10/2026-08-12');
        expect(changes).toEqual([]);

        calendar.pickDay('2026-08-21');
        const value = '2026-08-14/2026-08-21';
        await settle();
        expect(new FormData(form).get('period')).toBe(value);
        expect(Alpine.evaluate(form, 'period')).toBe(value);
        expect(changes).toEqual([['input', value], ['change', value]]);

        host.querySelector('button').click();
        expect(new FormData(form).get('period')).toBe('2026-08-11/2026-08-13');
        expect(changes).toHaveLength(4);

        Alpine.evaluate(form, "period = '2026-09-10/2026-09-12'");
        await settle();
        expect(new FormData(form).get('period')).toBe('2026-09-10/2026-09-12');
        expect(changes).toHaveLength(4);

        form.reset();
        await settle();
        expect(new FormData(form).get('period')).toBe('2026-08-10/2026-08-12');
        expect(Alpine.evaluate(form, 'period')).toBe('2026-08-10/2026-08-12');
        expect(changes).toHaveLength(4);
    });

    it('preserves the committed date when preset bounds fail or the calendar is readonly', async () => {
        const form = mount(`<form>
            <div x-as="calendar" value="2026-08-12" min="2026-08-10" required>
                <input data-calendar-control hidden name="date">
                <button x-as="date-preset" value="2026-08-02">Out of bounds</button>
            </div>
        </form>`);
        const host = form.firstElementChild;
        await settle();
        host.querySelector('button').click();
        expect(new FormData(form).get('date')).toBe('2026-08-12');
        const calendar = Host.from(host).component('calendar');
        host.setAttribute('readonly', '');
        expect(calendar.clear()).toBe(false);
        host.removeAttribute('readonly');
        expect(calendar.clear()).toBe(true);
        expect(calendar.reportValidity()).toBe(false);
        expect(Alpine.evaluate(host, '$calendar.invalid')).toBe(true);
    });

    it('announces commits through authored markup with two calendars mounted', async () => {
        const root = mount(`<div>
            <div x-as="calendar" today="2026-08-13">
                <p role="status" x-text="$calendar.announcement"></p>
            </div>
            <div x-as="calendar" today="2026-08-13"></div>
        </div>`);
        const [first, second] = root.children;
        const status = first.firstElementChild;
        const addedElements = [];
        const observer = new MutationObserver((records) => {
            for (const { addedNodes } of records) {
                addedElements.push(...[...addedNodes].filter((node) => node.nodeType === Node.ELEMENT_NODE));
            }
        });
        observer.observe(document.body, { childList: true, subtree: true });

        try {
            await settle();
            expect(status.textContent).toBe('');
            Host.from(first).component('calendar').pickDay('2026-08-15');
            await settle();
            expect(status.textContent).toBe('Aug 15, 2026');
            expect(addedElements).toEqual([]);

            Alpine.destroyTree(second);
            second.remove();
            expect(first.firstElementChild).toBe(status);
            expect(status.textContent).toBe('Aug 15, 2026');
            expect(document.body.children).toHaveLength(1);
        } finally {
            observer.disconnect();
        }
    });

    it('cleans up when the host is destroyed and reconnects a replacement control', async () => {
        const form = mount(`<form><div x-as="calendar" value="2026-08-12">
            <input data-calendar-control hidden name="date">
        </div></form>`);
        const host = form.firstElementChild;
        await settle();
        const original = host.firstElementChild;
        const replacement = original.cloneNode();
        original.replaceWith(replacement);
        await settle();
        expect(replacement.value).toBe('2026-08-12');
        const calendar = Host.from(host).component('calendar');
        Alpine.destroyTree(host);
        expect(Host.from(host)).toBeNull();
        Alpine.initTree(host);
        await settle();
        expect(Host.from(host).component('calendar')).not.toBe(calendar);
        expect(new FormData(form).get('date')).toBe('2026-08-12');
    });
});

describe('local date/time picker', () => {
    it('validates minute precision and formats wall-clock values', () => {
        const type = 'datetime-local';
        const value = '2026-03-29T02:30';
        const parsed = parseCalendarValue(value, 'single', type);
        expect(parsed).toEqual({ value, parts: [value], valid: true });
        expect(formatCalendarValue(parsed.parts, 'en-GB', 'medium', type)).toContain('02:30');
        for (const invalid of ['2026-03-29T24:00', '2026-03-29T01:00Z', '2026-03-29T01:00:00', '2026-02-29T01:00']) {
            expect(parseCalendarValue(invalid, 'single', type).valid).toBe(false);
        }
    });

    it('keeps local time edits and presets in the draft until a valid Apply', async () => {
        const form = mount(`<form x-data="{ shift: '2026-08-12T09:00/2026-08-12T17:00' }">
            <div x-as="date-picker" x-model="shift" type="datetime-local" selection="range"
                today="2026-08-12" min="2026-08-12T08:00" max="2026-08-25T18:00">
                <input data-calendar-control hidden name="shift">
            </div>
        </form>`);
        const host = form.firstElementChild;
        const changes = [];
        form.addEventListener('change', (event) => changes.push(event.detail));
        await settle();
        const picker = Host.from(host).component('date-picker');
        picker.setDraftPart(1, 'time', '08:59');
        expect(picker.apply()).toBe(false);
        expect(Alpine.evaluate(host, '$datePicker.draftIssue.part')).toBe('time');
        expect(changes).toEqual([]);

        picker.applyPreset(null, 'today');
        expect(Alpine.evaluate(host, '$datePicker.draftParts[1].time')).toBe('08:59');
        picker.setDraftPart(1, 'time', '16:00');
        expect(new FormData(form).get('shift')).toBe('2026-08-12T09:00/2026-08-12T17:00');
        expect(picker.apply()).toBe(true);
        const value = '2026-08-12T09:00/2026-08-12T16:00';
        expect(new FormData(form).get('shift')).toBe(value);
        expect(Alpine.evaluate(form, 'shift')).toBe(value);
        expect(changes).toEqual([value]);

        picker.applyPreset('2026-08-25T17:00/2026-08-25T18:01');
        expect(picker.apply()).toBe(false);
        expect(Alpine.evaluate(host, '$datePicker.draftIssue.message')).toContain('2026-08-25T18:00');
        expect(picker.cancelDraft()).toBe(true);
        expect(Alpine.evaluate(host, '$datePicker.draftParts[1].time')).toBe('16:00');
        expect(changes).toEqual([value]);
    });
});