import { Component } from '../../component.js';
import { publishValue, watchHostModel } from '../../support/model.js';

let nextRepeaterId = 0;

function records(value) {
    return Array.isArray(value)
        ? value.filter((row) => row && typeof row === 'object' && !Array.isArray(row))
        : [];
}

function copy(value) {
    return JSON.parse(JSON.stringify(value));
}

function integer(value, fallback) {
    return value !== null && /^\d+$/.test(value) ? Number(value) : fallback;
}

/** Row state and focus for consumer-authored keyed templates and form fields. */
export class Repeater extends Component {
    setup() {
        this.nextKey = 0;
        this.prefix = this.el.id || 'repeater-' + ++nextRepeaterId;
        this.state = this.reactive({ rows: [], min: 0, max: null, disabled: false });
        this.readLimits();
        this.defaults = this.initialRows();
        this.replace(this.defaults);
    }

    mount() {
        queueMicrotask(() => queueMicrotask(() => this.connect()));
        this.listen(this.el.ownerDocument, 'reset', (event) => {
            if (event.target !== this.el.closest('form')) return;
            this.resetting = true;
            // Let the browser and the row's own model/reset listeners finish first.
            setTimeout(() => globalThis.Alpine.nextTick(() => {
                if (this.host.destroyed) return;
                if (!event.defaultPrevented) {
                    const changed = this.snapshot !== JSON.stringify(this.defaults);
                    this.replace(this.defaults);
                    if (changed) publishValue(this.el, this.value());
                }
                this.resetting = false;
            }), 0);
        }, true);
    }

    connect() {
        if (this.host.destroyed) return;
        const model = this.el._x_model;
        if (model) {
            this.defaults = copy(records(model.get()));
            this.replace(this.defaults);
        }
        watchHostModel(this, (value) => {
            if (!this.resetting) this.replace(value);
        });
        this.onCleanup(globalThis.Alpine.watch(() => this.value(), () => {
            if (!this.host.destroyed && !this.resetting) this.commit();
        }));
    }

    mergeScope() {
        return {
            get rows() { return this.state.rows; },
            get value() { return this.value(); },
            set value(value) {
                if (this.replace(value)) publishValue(this.el, this.value());
            },
            get canAdd() { return this.canAdd(); },
            get canRemove() { return this.canRemove(); },
            get disabled() { return this.state.disabled; },
            fieldName: this.fieldName,
            fieldId: this.fieldId,
            add: this.add,
            remove: this.remove,
        };
    }

    readLimits() {
        this.state.min = integer(this.attrs.get('data-repeater-min'), 1);
        const max = integer(this.attrs.get('data-repeater-max'), null);
        this.state.max = max === null ? null : Math.max(max, this.state.min);
        this.state.disabled = this.attrs.boolean('disabled');
    }

    blank() {
        return JSON.parse(this.attrs.get('data-repeater-default') ?? '{}');
    }

    initialRows() {
        const rows = records(JSON.parse(this.attrs.get('data-repeater-value') ?? '[]'));
        const missing = this.state.min - rows.length;
        return missing > 0 ? [...rows, ...Array.from({ length: missing }, () => this.blank())] : rows;
    }

    value() {
        return copy(this.state.rows.map((row) => row.data));
    }

    externalKey(data) {
        const field = this.attrs.get('data-repeater-row-key');
        if (!field || !Object.hasOwn(data, field)) return null;
        const value = data[field];
        return typeof value === 'string' || typeof value === 'number' ? String(value) : null;
    }

    replace(value) {
        const incoming = records(value);
        const snapshot = JSON.stringify(incoming);
        const changed = snapshot !== JSON.stringify(this.value());
        this.snapshot = snapshot;
        if (!changed) return false;

        const previous = this.state.rows;
        const byExternalKey = new Map(previous.map((entry) => [this.externalKey(entry.data), entry]));
        const used = new Set();
        this.state.rows = incoming.map((data, index) => {
            const externalKey = this.externalKey(data);
            const positional = previous[index];
            const match = externalKey !== null
                ? byExternalKey.get(externalKey)
                : positional && this.externalKey(positional.data) === null ? positional : null;
            const key = match && !used.has(match.key) ? match.key : ++this.nextKey;
            used.add(key);
            return { key, data: copy(data) };
        });
        return true;
    }

    commit() {
        const value = this.value();
        const snapshot = JSON.stringify(value);
        if (snapshot === this.snapshot) return;
        this.snapshot = snapshot;
        publishValue(this.el, value);
    }

    canAdd() {
        return !this.state.disabled && (this.state.max === null || this.state.rows.length < this.state.max);
    }

    canRemove() {
        return !this.state.disabled && this.state.rows.length > this.state.min;
    }

    add() {
        if (!this.canAdd() || this.el.matches(':disabled')) return false;
        const key = ++this.nextKey;
        this.state.rows = [...this.state.rows, { key, data: this.blank() }];
        this.commit();
        this.focusRow(key);
        return true;
    }

    remove(key) {
        if (!this.canRemove() || this.el.matches(':disabled')) return false;
        const index = this.state.rows.findIndex((entry) => entry.key === key);
        if (index === -1) return false;
        this.state.rows = this.state.rows.filter((entry) => entry.key !== key);
        this.commit();
        this.focusRow((this.state.rows[index] ?? this.state.rows[index - 1])?.key);
        return true;
    }

    focusRow(key) {
        globalThis.Alpine.nextTick(() => {
            if (this.host.destroyed) return;
            const list = this.el.querySelector(':scope > [data-repeater-rows]') ?? this.el;
            const row = key == null ? null : list.querySelector(`:scope > [data-repeater-row="${key}"]`);
            const control = row?.querySelector('[data-repeater-focus]:not(:disabled), input:not([type="hidden"]):not(:disabled), textarea:not(:disabled), select:not(:disabled)');
            (control ?? this.el.querySelector(':scope > [data-repeater-add]'))?.focus();
        });
    }

    fieldName(index, key) {
        const name = this.attrs.get('data-repeater-name');
        return name ? `${name}[${index}][${key}]` : null;
    }

    fieldId(rowKey, key) {
        return `${this.prefix}-${rowKey}-${encodeURIComponent(key)}`;
    }

    attributeChanged(name) {
        if (name === 'disabled' || name === 'data-repeater-min' || name === 'data-repeater-max') this.readLimits();
        if (name === 'data-repeater-value' && !this.el._x_model) this.replace(this.initialRows());
    }
}
