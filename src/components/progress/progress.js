import { Component } from '../../component.js';

function asNumber(value, fallback) {
    const numeric = Number(value);
    return Number.isFinite(numeric) ? numeric : fallback;
}

function asValue(value) {
    if (value === null || value === undefined || value === '') return null;
    const numeric = Number(value);
    return Number.isFinite(numeric) ? numeric : null;
}

function percentageFor(value, max) {
    if (!Number.isFinite(max) || max <= 0) return 0;
    return Math.max(0, Math.min(100, (value / max) * 100));
}

/**
 * Headless progress. A progress element shows the value; any other host
 * only exposes it for the consumer to bind.
 */
export class Progress extends Component {
    setup() {
        this.initialized = false;
        this.syncingHost = false;
        this.state = this.reactive({
            value: null,
            max: 100,
            determinate: false,
            percentage: null,
        });
    }

    mount() {
        queueMicrotask(() => queueMicrotask(() => this.initialize()));
    }

    mergeScope() {
        return {
            get value() { return this.state.value; },
            set value(value) { this.applyValue(value); },
            get max() { return this.state.max; },
            set max(value) { this.setMax(value); },
            get determinate() { return this.state.determinate; },
            get percentage() { return this.state.percentage; },
        };
    }

    initialize() {
        if (this.initialized || !this.el.isConnected) return;
        this.initialized = true;
        this.state.max = this.readMax();
        const model = this.el._x_model;
        if (model) this.applyValue(model.get(), { dispatch: false });
        else this.applyValue(this.attrs.has('value') ? this.attrs.get('value') : null, { dispatch: false });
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

    readMax() {
        if (!this.attrs.has('max')) return 100;
        return asNumber(this.attrs.get('max'), 100);
    }

    setMax(value) {
        const max = asNumber(value, 100);
        if (this.el.getAttribute('max') !== String(max)) {
            this.host.mutate((element) => element.setAttribute('max', String(max)));
        }
        this.state.max = max;
        this.publish();
    }

    applyValue(value, { dispatch = true } = {}) {
        this.state.value = asValue(value);
        this.publish();
        if (dispatch) this.commitModel();
    }

    publish() {
        const value = this.state.value;
        const determinate = value !== null;
        this.state.determinate = determinate;
        this.state.percentage = determinate ? percentageFor(value, this.state.max) : null;
        this.reflect();
    }

    reflect() {
        if (this.el.localName !== 'progress') return;
        this.host.mutate((element) => {
            element.max = this.state.max;
            if (this.state.determinate) element.value = this.state.value;
            else element.removeAttribute('value');
        });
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
        if (!this.initialized || this.syncingHost) return;
        if (name === 'max') {
            this.state.max = this.readMax();
            this.publish();
            return;
        }
        if (name === 'value' && !this.el._x_model) {
            this.applyValue(this.attrs.has('value') ? this.attrs.get('value') : null, { dispatch: false });
        }
    }
}
