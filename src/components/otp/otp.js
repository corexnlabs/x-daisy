import { Component } from '../../component.js';

const MIN_LENGTH = 1;
const MAX_LENGTH = 8;
const DEFAULT_LENGTH = 6;

function normalizeLength(value) {
    const text = String(value ?? '').trim();
    if (!/^[1-8]$/.test(text)) {
        throw new Error(`Component 'otp' length must be an integer from ${MIN_LENGTH} to ${MAX_LENGTH}.`);
    }
    return Number(text);
}

/**
 * Headless one-time code. One descendant input holds the value.
 * The consumer supplies the field and its classes.
 */
export class Otp extends Component {
    setup() {
        this.initialized = false;
        this.syncingHost = false;
        this.missingFieldReported = false;
        this.lastCompleted = null;
        this.state = this.reactive({
            value: '',
            length: DEFAULT_LENGTH,
            complete: false,
        });
    }

    mount() {
        this.listen(this.el, 'input', (event) => this.onFieldInput(event));
        queueMicrotask(() => queueMicrotask(() => this.initialize()));
    }

    mergeScope() {
        return {
            get value() { return this.state.value; },
            set value(value) { this.applyValue(value); },
            get length() { return this.state.length; },
            set length(value) { this.setLength(value); },
            get complete() { return this.state.complete; },
        };
    }

    initialize() {
        if (this.initialized || !this.el.isConnected) return;
        this.initialized = true;
        this.state.length = this.readLength();
        this.syncConstraints();
        this.syncCells();
        const model = this.el._x_model;
        if (model) this.applyValue(model.get(), { dispatch: false });
        else if (this.field()) this.applyValue(this.field().value, { dispatch: false });
        else this.syncComplete({ dispatch: false });
        this.startModelEffect();
        const observer = new MutationObserver(() => this.syncCells());
        observer.observe(this.el, { childList: true });
        this.onCleanup(() => observer.disconnect());
    }

    startModelEffect() {
        const Alpine = globalThis.Alpine;
        if (!Alpine?.effect || !this.el._x_model) return;
        const runner = Alpine.effect(() => {
            const value = this.el._x_model?.get();
            if (this.syncingHost) return;
            this.applyValue(value, { dispatch: false });
        });
        this.onCleanup(() => Alpine.release?.(runner));
    }

    readLength() {
        if (!this.attrs.has('length')) return DEFAULT_LENGTH;
        return normalizeLength(this.attrs.get('length'));
    }

    setLength(value) {
        const length = normalizeLength(value);
        if (this.el.getAttribute('length') !== String(length)) {
            this.host.mutate((element) => element.setAttribute('length', String(length)));
        }
        this.state.length = length;
        this.syncConstraints();
        this.syncCells();
        this.syncComplete({ dispatch: true });
    }

    field() {
        if (this.el.localName === 'input') return this.el;
        return this.el.querySelector('input');
    }

    requireField() {
        const field = this.field();
        if (field) return field;
        if (!this.missingFieldReported) {
            this.missingFieldReported = true;
            console.error("Component 'otp' requires a descendant input.");
        }
        return null;
    }

    syncConstraints() {
        const field = this.field();
        if (!field) return;
        const length = this.state.length;
        field.maxLength = length;
        field.pattern = `[0-9]{${length}}`;
        field.inputMode = 'numeric';
        field.autocomplete = 'one-time-code';
    }

    syncCells() {
        const template = this.el.querySelector(':scope > template[data-otp-cell-template]');
        const cell = template?.content.firstElementChild;
        const field = this.field();
        if (!cell?.hasAttribute('data-otp-cell') || field?.parentNode !== this.el) return;

        const cells = [...this.el.querySelectorAll(':scope > [data-otp-cell]')];
        const length = this.state.length;
        if (cells.length === length) return;

        this.host.mutate(() => {
            for (const extra of cells.slice(length)) extra.remove();
            for (let index = cells.length; index < length; index += 1) {
                field.before(cell.cloneNode(true));
            }
        });
    }

    onFieldInput(event) {
        const field = this.field();
        if (!this.initialized || this.syncingHost || !field || event.target !== field) return;
        this.state.value = field.value;
        this.commitModel();
        this.syncComplete({ dispatch: true });
    }

    applyValue(value, { dispatch = true } = {}) {
        const next = value == null ? '' : String(value);
        this.state.value = next;
        const field = this.field();
        if (field && field.value !== next) field.value = next;
        if (dispatch) this.commitModel();
        this.syncComplete({ dispatch });
    }

    commitModel() {
        this.syncingHost = true;
        try {
            this.el._x_model?.set(this.state.value);
        } finally {
            this.syncingHost = false;
        }
    }

    syncComplete({ dispatch }) {
        const field = this.field();
        const value = field?.value ?? this.state.value;
        const reached = value.length === this.state.length && (field?.validity?.valid ?? false);
        this.state.complete = reached;
        if (!reached) {
            this.lastCompleted = null;
            return false;
        }
        if (!dispatch || this.lastCompleted === value) return false;
        this.lastCompleted = value;
        const event = new CustomEvent('complete', {
            bubbles: true,
            composed: true,
            cancelable: true,
            detail: { value, length: this.state.length },
        });
        const accepted = this.el.dispatchEvent(event);
        if (accepted && this.autoSubmit()) (field?.form ?? this.el.closest('form'))?.requestSubmit?.();
        return accepted;
    }

    autoSubmit() {
        return this.attrs.boolean('auto-submit');
    }

    attributeChanged(name) {
        if (!this.initialized || name !== 'length') return;
        const length = this.readLength();
        if (length === this.state.length) return;
        this.state.length = length;
        this.syncConstraints();
        this.syncCells();
        this.syncComplete({ dispatch: true });
    }
}
