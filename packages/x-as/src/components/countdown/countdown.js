import { Component } from '../../component.js';

export function splitCountdown(value) {
    const text = value == null ? '' : String(value);
    return (text.match(/\D+|\d/g) ?? []).map((part) => ({
        type: /^\d$/.test(part) ? 'digit' : 'text',
        value: part,
    }));
}

/**
 * Headless countdown parts. The bound string is the source; this does not tick.
 */
export class Countdown extends Component {
    setup() {
        this.initialized = false;
        this.syncingHost = false;
        this.state = this.reactive({
            value: '',
            parts: [],
        });
    }

    mount() {
        queueMicrotask(() => queueMicrotask(() => this.initialize()));
    }

    mergeScope() {
        return {
            get value() { return this.state.value; },
            set value(value) { this.applyValue(value); },
            get parts() { return this.state.parts; },
        };
    }

    initialize() {
        if (this.initialized || !this.el.isConnected) return;
        this.initialized = true;
        const model = this.el._x_model;
        if (model) this.applyValue(model.get(), { dispatch: false });
        else this.applyValue(this.attrs.has('value') ? this.attrs.get('value') : '', { dispatch: false });
        this.startModelEffect();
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

    applyValue(value, { dispatch = true } = {}) {
        const next = value == null ? '' : String(value);
        this.state.value = next;
        this.state.parts = splitCountdown(next);
        if (dispatch) this.commitModel();
    }

    commitModel() {
        this.syncingHost = true;
        try {
            this.el._x_model?.set(this.state.value);
        } finally {
            this.syncingHost = false;
        }
    }

    attributeChanged(name) {
        if (!this.initialized || name !== 'value' || this.el._x_model) return;
        this.applyValue(this.attrs.has('value') ? this.attrs.get('value') : '', { dispatch: false });
    }
}
