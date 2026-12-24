import { Component } from '../../component.js';
import { CalendarDriver } from './calendar-driver.js';
import { calendarLocale, formatCalendarValue, parseCalendarDate, parseCalendarValue, presetDates, todayDate } from './value.js';

let nextId = 0;
const gridOptions = new Set(['min', 'max', 'disabled', 'readonly', 'locale', 'lang', 'dir', 'today',
    'start-of-week', 'first-day-of-week', 'months', 'show-week-numbers', 'selection', 'type']);

export class Calendar extends Component {
    setup() {
        this.calendarId = this.el.id || `x-as-calendar-${++nextId}`;
        this.state = this.reactive({
            value: '', rangeStart: '', hovered: '', revision: 0, announcement: '',
            invalid: false, validationMessage: '', presentation: '', open: false, valid: true,
        });
        this.driver = null;
        this.gridSnapshot = null;
        this.control = null;
        this.controlCleanup = null;
        this.formCleanup = null;
        this.defaultValue = '';
        this.externalInvalid = false;
        this.customError = '';
        this.syncing = false;
        this.initialized = false;
    }

    mount() {
        const handle = (event) => {
            if (event.target !== this.el || this.syncing || !this.initialized) return;
            this.applyExternal(this.el.value);
        };
        this.listen(this.el, 'input', handle);
        this.listen(this.el, 'change', handle);
        for (const type of ['click', 'keydown', 'pointermove', 'pointerleave']) {
            this.listen(this.el, type, (event) => this.driver?.route(event), type === 'pointerleave');
        }
        queueMicrotask(() => queueMicrotask(() => this.initialize()));
    }

    initialize() {
        if (this.host.destroyed || !this.el.isConnected) return;
        this.initialized = true;
        this.applyExternal(this.el._x_model ? this.el._x_model.get() : (this.attrs.get('value') ?? this.el.value));
        this.defaultValue = this.state.value;
        this.driver = new CalendarDriver(this);
        this.invalidateGrid();
        const observer = new MutationObserver(() => this.connectControl());
        observer.observe(this.el, { childList: true, subtree: true, attributes: true, attributeFilter: ['form'] });
        this.onCleanup(() => observer.disconnect());
        if (!this.el._x_model) return;
        const Alpine = globalThis.Alpine;
        const runner = Alpine.effect(() => {
            const value = this.el._x_model?.get();
            queueMicrotask(() => {
                if (!this.host.destroyed && value !== this.state.value) this.applyExternal(value);
            });
        });
        this.onCleanup(() => Alpine.release(runner));
    }

    selection() {
        return this.attrs.get('selection') === 'range' ? 'range' : 'single';
    }

    layout() {
        return this.attrs.get('layout') === 'fill' ? 'fill' : 'fit';
    }

    disabled() {
        return this.attrs.boolean('disabled') || Boolean(this.control?.matches(':disabled'));
    }

    readonly() {
        return this.attrs.boolean('readonly');
    }

    locale() {
        return calendarLocale(this.attrs.get('locale') || this.el.closest('[lang]')?.lang);
    }

    today() {
        return todayDate(this.attrs.get('today'));
    }

    startOfWeek() {
        const value = this.attrs.get('start-of-week') ?? this.attrs.get('first-day-of-week');
        return /^[0-6]$/.test(value ?? '') ? Number(value) : 1;
    }

    inputType() {
        return 'date';
    }

    parse(value) {
        return parseCalendarValue(value, this.selection(), this.inputType());
    }

    dateParts() {
        return this.state.rangeStart ? [this.state.rangeStart] : this.parse(this.state.value).parts;
    }

    boundedDate(value) {
        const min = parseCalendarDate(this.attrs.get('min')?.slice(0, 10));
        const max = parseCalendarDate(this.attrs.get('max')?.slice(0, 10));
        if (min && value.compare(min) < 0) return min;
        if (max && value.compare(max) > 0) return max;
        return value;
    }

    focusDate() {
        return this.boundedDate(parseCalendarDate(this.dateParts()[0]) ?? this.today());
    }

    machineProps() {
        const requestedMonths = Number(this.attrs.get('months')) || 1;
        return {
            id: this.calendarId,
            inline: true,
            locale: this.locale(),
            dir: this.el.closest('[dir]')?.dir === 'rtl' ? 'rtl' : 'ltr',
            timeZone: 'UTC',
            selectionMode: this.selection(),
            value: this.dateParts().map(parseCalendarDate).filter(Boolean),
            defaultFocusedValue: this.focusDate(),
            min: parseCalendarDate(this.attrs.get('min')?.slice(0, 10)) ?? undefined,
            max: parseCalendarDate(this.attrs.get('max')?.slice(0, 10)) ?? undefined,
            startOfWeek: this.startOfWeek(),
            numOfMonths: Math.max(1, Math.min(3, Math.trunc(requestedMonths))),
            showWeekNumbers: this.attrs.boolean('show-week-numbers'),
            disabled: this.disabled(),
            readOnly: this.readonly(),
            closeOnSelect: false,
        };
    }

    invalidateGrid() {
        this.gridSnapshot = null;
        this.state.revision += 1;
    }

    grid() {
        // Pointer previews update the view without changing Zag's controlled selection.
        const { hovered, revision } = this.state;
        if (!this.driver) return null;
        if (this.gridSnapshot?.revision !== revision || this.gridSnapshot.hovered !== hovered) {
            this.gridSnapshot = { revision, hovered, view: this.driver.view() };
        }
        return this.gridSnapshot.view;
    }

    bind(element, props) {
        if (props) this.driver?.bind(element, props);
    }

    resetDraftState() {
        this.state.rangeStart = '';
        this.state.hovered = '';
    }

    cancelDraft() {
        if (!this.state.rangeStart) return false;
        this.resetDraftState();
        this.driver?.update();
        return true;
    }

    applyExternal(value) {
        const parsed = this.parse(value);
        this.externalInvalid = !parsed.valid;
        this.state.announcement = '';
        this.writeValue(parsed.value);
        this.driver?.focus(this.focusDate());
    }

    writeValue(value) {
        this.state.value = value;
        this.resetDraftState();
        this.el.value = value;
        this.driver?.update();
        this.connectControl();
    }

    commit(value) {
        const changed = value !== this.state.value || this.externalInvalid;
        this.externalInvalid = false;
        this.writeValue(value);
        if (!changed) return false;
        this.state.announcement = this.format();
        this.syncing = true;
        try {
            this.el._x_model?.set(value);
            for (const type of ['input', 'change']) {
                this.el.dispatchEvent(new CustomEvent(type, { bubbles: true, detail: value }));
            }
        } finally {
            this.syncing = false;
        }
        return true;
    }

    selectValue(value, { recenter = true } = {}) {
        if (this.disabled() || this.readonly()) return false;
        const parsed = this.parse(value);
        if (!parsed.valid || this.boundsError(parsed.parts)) return false;
        const changed = this.commit(parsed.value);
        if (recenter) this.driver?.focus(this.focusDate());
        if (parsed.value) this.selectionCompleted?.();
        return changed;
    }

    pickDay(value) {
        if (this.disabled() || this.readonly()) return;
        this.driver.focus(parseCalendarDate(value));
        if (this.selection() === 'single') {
            this.selectValue(value, { recenter: false });
        } else if (this.state.rangeStart) {
            this.selectValue([this.state.rangeStart, value].sort().join('/'), { recenter: false });
        } else {
            this.state.rangeStart = value;
            this.driver.update();
        }
    }

    presetParts(name) {
        const dates = presetDates(String(name ?? '').trim().toLowerCase(), this.today(), this.startOfWeek()).map(String);
        if (this.selection() === 'single') return dates.slice(-1);
        return dates.length === 1 ? [dates[0], dates[0]] : dates;
    }

    applyPreset(value, preset) {
        const parts = value ? this.parse(value).parts : this.presetParts(preset);
        return parts.length > 0 && this.selectValue(parts.join('/'));
    }

    clear() {
        if (this.disabled() || this.readonly()) return false;
        const hadDraft = this.cancelDraft();
        return this.commit('') || hadDraft;
    }

    boundsError(parts) {
        const min = parseCalendarValue(this.attrs.get('min'), 'single', this.inputType()).value;
        const max = parseCalendarValue(this.attrs.get('max'), 'single', this.inputType()).value;
        if (min && parts.some((value) => value < min)) return `Choose a value on or after ${min}.`;
        if (max && parts.some((value) => value > max)) return `Choose a value on or before ${max}.`;
        return '';
    }

    connectControl() {
        const control = this.el.querySelector(':scope > [data-calendar-control]');
        if (control !== this.control) {
            this.controlCleanup?.();
            this.control = control;
            if (control) {
                const invalid = (event) => {
                    event.preventDefault();
                    this.syncValidity(true);
                    this.focusValidationTarget();
                };
                control.addEventListener('invalid', invalid);
                this.controlCleanup = () => control.removeEventListener('invalid', invalid);
            }
        }
        this.bindFormReset();
        this.syncValidity();
    }

    bindFormReset() {
        const form = this.control?.form;
        if (this.formCleanup?.form === form) return;
        this.formCleanup?.();
        this.formCleanup = null;
        if (!form) return;
        const reset = (event) => queueMicrotask(() => {
            if (event.defaultPrevented || this.host.destroyed) return;
            this.applyExternal(this.defaultValue);
            this.el._x_model?.set(this.defaultValue);
            this.state.invalid = false;
            this.syncValidity();
        });
        form.addEventListener('reset', reset);
        this.formCleanup = Object.assign(() => form.removeEventListener('reset', reset), { form });
    }

    syncValidity(show = false) {
        const error = this.attrs.get('error') || this.customError
            || (this.externalInvalid ? 'Enter a valid calendar value.' : this.boundsError(this.parse(this.state.value).parts));
        if (this.control) {
            if (this.control.value !== this.state.value) this.control.value = this.state.value;
            this.control.required = this.attrs.boolean('required');
            this.control.disabled = this.attrs.boolean('disabled');
            this.control.readOnly = this.readonly();
            this.control.setCustomValidity(error);
        }
        this.state.valid = this.control?.willValidate ? this.control.validity.valid : !error;
        this.state.invalid = Boolean(error || show || this.state.invalid) && !this.state.valid;
        this.state.validationMessage = this.state.invalid ? (error || this.control?.validationMessage || '') : '';
    }

    focusGrid() {
        const grid = this.el.querySelector('[data-calendar-grid]');
        const focusable = grid?.querySelector('[data-part="table-cell-trigger"][tabindex="0"]')
            ?? grid?.querySelector('button:not([disabled]):not([aria-disabled="true"])');
        (focusable ?? grid)?.focus({ preventScroll: true });
    }

    focusValidationTarget() {
        this.focusGrid();
    }

    checkValidity() {
        return this.control?.checkValidity() ?? this.state.valid;
    }

    reportValidity() {
        return this.control?.reportValidity() ?? this.state.valid;
    }

    setCustomValidity(message = '') {
        this.customError = String(message);
        this.syncValidity();
    }

    format() {
        return formatCalendarValue(this.parse(this.state.value).parts, this.locale(), this.attrs.get('date-style'), this.inputType());
    }

    mergeScope() {
        return {
            get value() { return this.state.value; },
            set value(value) { this.selectValue(value); },
            get draft() { return this.state.rangeStart; },
            get rangePending() { return Boolean(this.state.rangeStart); },
            get selection() { this.state.revision; return this.selection(); },
            get displayValue() { this.state.revision; return this.format(); },
            get announcement() { return this.state.announcement; },
            get grid() { return this.grid(); },
            get layout() { this.state.revision; return this.layout(); },
            get disabled() { this.state.revision; return this.disabled(); },
            get readonly() { this.state.revision; return this.readonly(); },
            get formControl() { return this.control; },
            get form() { return this.control?.form ?? null; },
            get validity() { this.state.valid; return this.control?.validity ?? null; },
            get valid() { return this.state.valid; },
            get invalid() { return this.state.invalid; },
            get validationMessage() { return this.state.validationMessage; },
            bind: this.bind,
            clear: this.clear,
            applyPreset: this.applyPreset,
            cancelDraft: this.cancelDraft,
            checkValidity: this.checkValidity,
            reportValidity: this.reportValidity,
            setCustomValidity: this.setCustomValidity,
        };
    }

    attributeChanged(name) {
        if (!this.initialized) return;
        if (name === 'value' && !this.el._x_model) this.applyExternal(this.attrs.get('value'));
        else if (name === 'selection' || name === 'type') this.applyExternal(this.state.value);
        else if (gridOptions.has(name)) {
            this.syncValidity();
            this.driver.update();
            if (name === 'min' || name === 'max' || name === 'today') this.driver.focus(this.focusDate());
        } else if (name === 'required' || name === 'error') this.syncValidity();
        else if (name === 'date-style' || name === 'layout') this.invalidateGrid();
    }

    destroy() {
        this.driver?.destroy();
        this.controlCleanup?.();
        this.formCleanup?.();
    }
}
