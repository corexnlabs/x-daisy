import * as datePicker from '@zag-js/date-picker';
import { normalizeProps, VanillaMachine } from '@zag-js/vanilla';
import { parseCalendarDate } from './value.js';

const columns = 4;

// Announcements belong to the consumer's markup. Zag's announcer uses a shared document node.
const inlineCalendarMachine = {
    ...datePicker.machine,
    effects: datePicker.machine.effects.filter((effect) => effect !== 'setupLiveRegion'),
};

/** Zag owns grid navigation. The caller owns selection and the actual elements. */
export class CalendarDriver {
    constructor(calendar) {
        this.calendar = calendar;
        this.parts = new WeakMap();
        this.authoredLabels = new WeakSet();
        this.service = new VanillaMachine(inlineCalendarMachine, () => calendar.machineProps());
        this.unsubscribe = this.service.subscribe(() => calendar.invalidateGrid());
        this.service.start();
    }

    get api() {
        return datePicker.connect(this.service.service, normalizeProps);
    }

    focus(date, view = 'day') {
        const api = this.api;
        if (api.view !== view) api.setView(view);
        api.setFocusedValue(date);
    }

    update() {
        this.service.updateProps(() => this.calendar.machineProps());
        this.calendar.invalidateGrid();
    }

    view() {
        const api = this.api;
        const { view } = api;
        const table = (id) => api.getTableProps({ id, view, columns: view === 'day' ? 7 : columns });
        let months = [];
        let options = [];
        let label = api.visibleRangeText.formatted;

        if (view === 'day') {
            months = Array.from({ length: api.numOfMonths }, (_, index) => {
                const offset = api.getOffset({ months: index });
                const start = offset.visibleRange.start;
                const visibleRange = { start, end: start.add({ months: 1 }).subtract({ days: 1 }) };
                return {
                    key: String(start),
                    label: offset.visibleRangeText.start,
                    table: table(`month-${index}`),
                    weeks: offset.weeks.map((week) => ({
                        key: String(week[0]),
                        number: api.showWeekNumbers ? api.getWeekNumber(week) : null,
                        days: week.map((value) => this.day(api, value, visibleRange)),
                    })),
                };
            });
        } else {
            const month = view === 'month';
            const rows = month ? api.getMonthsGrid({ columns, format: 'short' }) : api.getYearsGrid({ columns });
            options = rows.map((row) => row.map((entry) => {
                const props = { value: entry.value, columns, disabled: entry.disabled };
                const cell = month ? api.getMonthTableCellProps(props) : api.getYearTableCellProps(props);
                const button = month ? api.getMonthTableCellTriggerProps(props) : api.getYearTableCellTriggerProps(props);
                // A boundary month remains selectable if it contains any allowed day.
                if (month && entry.disabled) this.enableBoundaryMonth(api, entry, cell, button);
                // Each option occupies one grid column, including when a row is incomplete.
                delete cell.colspan;
                return { ...entry, cell, button };
            }));
            const decade = api.getDecade();
            label = month ? String(api.focusedValue.year) : `${decade.start} – ${decade.end}`;
        }

        return Object.freeze({
            view, label, months, options, weekdays: api.weekDays, showWeekNumbers: api.showWeekNumbers,
            previous: api.getPrevTriggerProps({ view }),
            next: api.getNextTriggerProps({ view }),
            changeView: api.getViewTriggerProps({ view }),
            table: table(view),
            content: { id: api.getContentProps().id },
        });
    }

    enableBoundaryMonth(api, entry, cell, button) {
        const date = api.focusedValue.set({ month: entry.value });
        const bounded = this.calendar.boundedDate(date);
        if (bounded.year !== date.year || bounded.month !== date.month || this.calendar.disabled()) return;

        cell['aria-disabled'] = 'false';
        button['aria-disabled'] = 'false';
        delete button['data-disabled'];
        button['data-selectable'] = '';
        button.onclick = (event) => {
            if (event.defaultPrevented || this.calendar.readonly()) return;
            this.focus(bounded);
            globalThis.Alpine.nextTick(() => this.calendar.focusGrid());
        };
    }

    day(api, date, visibleRange) {
        const value = String(date);
        const state = api.getDayTableCellState({ value: date, visibleRange });
        const cell = api.getDayTableCellProps({ value: date, visibleRange });
        const button = api.getDayTableCellTriggerProps({ value: date, visibleRange });
        const outside = date.compare(visibleRange.start) < 0 || date.compare(visibleRange.end) > 0;
        const today = value === String(this.calendar.today());
        const disabled = outside || !state.selectable || this.calendar.disabled();
        const draft = this.calendar.state.rangeStart;
        const preview = this.calendar.state.hovered || (draft ? String(api.focusedValue) : '');
        const previewed = Boolean(draft && preview && (draft <= value && value <= preview || preview <= value && value <= draft));

        cell['aria-disabled'] = String(disabled);
        cell['aria-selected'] = !outside && (state.selected || state.inRange);
        cell['aria-current'] = today && !outside ? 'date' : null;
        Object.assign(button, {
            id: outside ? null : button.id,
            tabindex: !disabled && state.focused ? 0 : -1,
            'aria-disabled': String(disabled),
            'aria-label': today ? `${state.valueText}, today` : state.valueText,
            'data-today': today ? '' : null,
            'data-outside-range': outside ? '' : null,
            'data-disabled': disabled ? '' : null,
            'data-in-hover-range': !disabled && previewed ? '' : null,
            onclick: (event) => {
                if (!disabled && !event.defaultPrevented) this.calendar.pickDay(value);
            },
            onpointermove: (event) => {
                if (!disabled && draft && event.pointerType !== 'touch') this.calendar.state.hovered = value;
            },
        });
        return {
            value, number: date.day, label: state.valueText, today, outside, disabled, weekend: state.weekend,
            selected: !outside && state.selected, rangeStart: !outside && state.firstInRange,
            rangeEnd: !outside && state.lastInRange, inRange: !outside && state.inRange,
            cell, button,
        };
    }

    bind(element, props) {
        const previous = this.parts.get(element);
        if (!previous && element.hasAttribute('aria-label')) this.authoredLabels.add(element);
        for (const name of Object.keys(previous ?? {})) {
            if (!name.startsWith('on') && !(name in props) && !this.isAuthoredLabel(element, name)) element.removeAttribute(name);
        }
        for (const [name, value] of Object.entries(props)) {
            if (name.startsWith('on') || this.isAuthoredLabel(element, name)) continue;
            if (value == null || value === false && !name.startsWith('aria-')) {
                if (element.hasAttribute(name)) element.removeAttribute(name);
            } else {
                const text = value === true && !name.startsWith('aria-') ? '' : String(value);
                if (element.getAttribute(name) !== text) element.setAttribute(name, text);
            }
        }
        this.parts.set(element, props);
    }

    isAuthoredLabel(element, name) {
        return name === 'aria-label' && this.authoredLabels.has(element);
    }

    route(event) {
        for (const element of event.composedPath()) {
            if (element === this.calendar.el || event.cancelBubble) return;
            if (this.parts.get(element)?.[`on${event.type}`]) this.handle(element, event);
            if (event.type === 'pointerleave') return;
        }
    }

    handle(element, event) {
        if (event.type === 'keydown' && element.getAttribute('role') === 'grid') {
            if (['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End', 'PageUp', 'PageDown'].includes(event.key)) {
                this.calendar.state.hovered = '';
            }
            if (element.dataset.view === 'day' && (event.key === 'Home' || event.key === 'End') && !event.defaultPrevented) {
                this.focusWeekBoundary(event.key);
                event.preventDefault();
                event.stopPropagation();
                return;
            }
            // Native buttons activate on Enter and Space. The grid callback would select twice.
            if (event.key === 'Enter' && event.target.localName === 'button') return;
        }
        if (event.type === 'pointerleave') this.calendar.state.hovered = '';
        this.parts.get(element)?.[`on${event.type}`]?.(event);
    }

    focusWeekBoundary(key) {
        const date = this.api.focusedValue;
        const dayOfWeek = (date.toDate('UTC').getUTCDay() - this.calendar.startOfWeek() + 7) % 7;
        const days = key === 'Home' ? -dayOfWeek : 6 - dayOfWeek;
        this.focus(this.calendar.boundedDate(date.add({ days })));
        globalThis.Alpine.nextTick(() => this.calendar.focusGrid());
    }

    destroy() {
        this.unsubscribe();
        this.service.stop();
    }
}
