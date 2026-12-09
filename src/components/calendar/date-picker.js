import { Host } from '../../host.js';
import { Calendar } from './calendar.js';
import { parseCalendarDate, parseCalendarValue, parseLocalTime } from './value.js';

export class DatePicker extends Calendar {
    setup() {
        super.setup();
        this.state.draftParts = [];
        this.state.draftIssue = null;
    }

    mount() {
        super.mount();
        this.listen(this.el, 'click', (event) => {
            if (event.defaultPrevented) return;
            const overlay = this.overlay();
            if (!overlay) return;

            // A full-viewport dialog can receive backdrop clicks on its own element.
            if (event.target === overlay.panel?.el && this.state.presentation === 'dialog') {
                if (event.target.getAttribute('closedby') === 'any' && overlay.dismissMode() !== 'manual') this.close();
                return;
            }

            const accessory = event.target.closest('[data-date-picker-accessory]');
            if (!accessory || accessory.closest('[data-date-picker-overlay]') !== overlay.el) return;
            const interactive = event.target.closest('a, button, input, select, textarea, summary, [contenteditable], [tabindex], [role="button"], [role="link"]');
            if (interactive && accessory.contains(interactive)) return;
            if (this.state.open) this.close();
            else this.show();
        });
        this.listen(this.el, 'overlaychange', (event) => {
            if (event.target !== this.overlay()?.el) return;
            this.state.open = event.detail.open;
            this.state.presentation = event.detail.presentation;
            if (this.state.open) {
                this.driver?.focus(this.focusDate());
                globalThis.Alpine.nextTick(() => {
                    if (this.state.open && !this.host.destroyed) this.focusGrid();
                });
            } else {
                this.cancelDraft();
            }
        });
        this.listen(this.el, 'presentationchange', (event) => {
            if (event.target !== this.overlay()?.el) return;
            this.state.presentation = event.detail.newPresentation;
        });
    }

    initialize() {
        super.initialize();
        this.state.presentation = this.overlay()?.state.presentation ?? 'dropdown';
    }

    overlay() {
        return Host.from(this.el.querySelector(':scope > [data-date-picker-overlay]'))?.component('overlay');
    }

    layout() {
        return this.attrs.has('layout') ? super.layout() : (this.state.presentation === 'dialog' ? 'fill' : 'fit');
    }

    inputType() {
        return this.attrs.get('type') === 'datetime-local' ? 'datetime-local' : 'date';
    }

    withTime() {
        return this.inputType() === 'datetime-local';
    }

    dateParts() {
        if (!this.withTime()) return super.dateParts();
        return this.state.draftParts.map(({ date }) => date).filter((value) => parseCalendarDate(value)).sort();
    }

    resetDraftState() {
        super.resetDraftState();
        this.state.draftIssue = null;
        const parts = this.parse(this.state.value).parts;
        this.state.draftParts = Array.from({ length: this.selection() === 'range' ? 2 : 1 }, (_, index) => {
            const [date = '', time = ''] = parts[index]?.split('T') ?? [];
            return { date, time };
        });
    }

    cancelDraft() {
        if (!this.withTime()) return super.cancelDraft();
        const draft = this.state.draftParts.map(({ date, time }) => date || time ? `${date}T${time}` : '');
        const committed = this.parse(this.state.value).parts;
        const changed = Boolean(this.state.rangeStart || this.state.draftIssue)
            || draft.some((value, index) => value !== (committed[index] ?? ''));
        if (changed) {
            this.resetDraftState();
            this.driver?.update();
        }
        return changed;
    }

    setDraftPart(index, key, value) {
        if (!this.withTime() || this.disabled() || this.readonly()) return;
        const part = this.state.draftParts[index];
        if (!part || !['date', 'time'].includes(key) || part[key] === value) return;
        part[key] = value;
        this.state.draftIssue = null;
        if (key === 'date') {
            super.resetDraftState();
            this.driver?.update();
            const date = parseCalendarDate(value);
            if (date) this.driver?.focus(this.boundedDate(date));
        }
    }

    pickDay(value) {
        if (!this.withTime()) return super.pickDay(value);
        if (this.disabled() || this.readonly()) return;
        this.state.draftIssue = null;
        this.driver.focus(parseCalendarDate(value));
        if (this.selection() === 'single') {
            this.state.draftParts[0].date = value;
        } else if (this.state.rangeStart) {
            const [start, end] = [this.state.rangeStart, value].sort();
            this.state.draftParts[0].date = start;
            this.state.draftParts[1].date = end;
            super.resetDraftState();
        } else {
            this.state.rangeStart = value;
            this.state.draftParts[0].date = value;
            this.state.draftParts[1].date = '';
        }
        this.driver.update();
    }

    applyPreset(value, preset) {
        if (!this.withTime()) return super.applyPreset(value, preset);
        if (this.disabled() || this.readonly()) return false;
        let parts = value ? this.parse(value).parts : this.presetParts(preset);
        if (value && !parts.length) parts = parseCalendarValue(value, this.selection()).parts;
        if (!parts.length) return false;
        super.resetDraftState();
        this.state.draftIssue = null;
        parts.forEach((value, index) => {
            const [date, time] = value.split('T');
            this.state.draftParts[index].date = date;
            if (time) this.state.draftParts[index].time = time;
        });
        this.driver?.update();
        this.driver?.focus(this.focusDate());
        return true;
    }

    validateDraft() {
        const parts = this.state.draftParts;
        const range = this.selection() === 'range';
        const values = [];
        for (const [index, { date, time }] of parts.entries()) {
            const endpoint = range ? (index ? 'end ' : 'start ') : '';
            if (!parseCalendarDate(date)) {
                return { index, part: 'date', message: `Enter a valid ${endpoint}date.` };
            }
            if (!parseLocalTime(time)) {
                return { index, part: 'time', message: `Enter a valid ${endpoint}time.` };
            }
            const value = `${date}T${time}`;
            const error = this.boundsError([value]);
            if (error) {
                const part = String(this.boundedDate(parseCalendarDate(date))) === date ? 'time' : 'date';
                return { index, part, message: error };
            }
            values.push(value);
        }
        if (range && values[0] > values[1]) {
            return { index: 1, part: parts[0].date === parts[1].date ? 'time' : 'date', message: 'The end must be on or after the start.' };
        }
        return { value: values.join('/') };
    }

    apply() {
        if (!this.withTime() || this.disabled() || this.readonly()) return false;
        const result = this.validateDraft();
        if (!('value' in result)) {
            this.state.draftIssue = result;
            this.el.querySelector(`[data-calendar-draft="${result.part}-${result.index}"]`)?.focus();
            return false;
        }
        this.commit(result.value);
        this.close();
        return true;
    }

    show() {
        if (this.disabled() || this.readonly()) return false;
        return this.overlay()?.show() ?? false;
    }

    close() {
        return this.overlay()?.hide({ restoreFocus: true }) ?? false;
    }

    toggleOverlay() {
        return this.state.open ? this.close() : this.show();
    }

    clear() {
        const changed = super.clear();
        if (changed) this.focusValidationTarget();
        return changed;
    }

    selectionCompleted() {
        if (!this.withTime() && (!this.attrs.has('close-on-select') || this.attrs.boolean('close-on-select'))) this.close();
    }

    focusValidationTarget() {
        this.el.querySelector('[data-date-picker-trigger]')?.focus({ preventScroll: true });
    }

    mergeScope() {
        const calendar = super.mergeScope();
        return Object.defineProperties(calendar, {
            open: {
                get() { return this.state.open; },
                set(value) { if (value) this.show(); else this.close(); },
            },
            presentation: { get() { return this.state.presentation; } },
            type: { get() { this.state.revision; return this.inputType(); } },
            draft: { get() { return this.withTime() ? this.state.draftParts : this.state.rangeStart; } },
            draftParts: { get() { return this.state.draftParts; } },
            draftIssue: { get() { return this.state.draftIssue; } },
            setDraftPart: { value: this.setDraftPart },
            apply: { value: this.apply },
            show: { value: this.show },
            close: { value: this.close },
            toggleOverlay: { value: this.toggleOverlay },
        });
    }
}
