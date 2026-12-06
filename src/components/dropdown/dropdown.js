import { Component } from '../../component.js';

function asOpen(value) {
    if (value === true || value === 1) return true;
    if (value === false || value === 0 || value === null || value === undefined || value === '') return false;

    const normalized = String(value).trim().toLowerCase();
    if (normalized === 'true' || normalized === '1' || normalized === 'on') return true;
    if (normalized === 'false' || normalized === '0' || normalized === 'off' || normalized === 'null' || normalized === 'no') {
        return false;
    }
    return Boolean(value);
}

function callOptions(options) {
    if (!options || typeof options !== 'object' || options instanceof Event) return {};
    return options;
}

/**
 * Headless menu layer. Markup, roles, and classes stay with the consumer.
 */
export class Dropdown extends Component {
    setup() {
        this.triggers = [];
        this.activeTrigger = null;
        this.initialized = false;
        this.syncingHost = false;
        this.state = this.reactive({
            open: false,
        });
    }

    mount() {
        this.listen(this.el.ownerDocument, 'pointerdown', (event) => {
            if (!this.state.open || this.dismissMode() === 'manual') return;
            const target = event.target;
            if (target instanceof Node && this.el.contains(target)) return;
            this.hide();
        });
        this.listen(this.el.ownerDocument, 'keydown', (event) => {
            if (event.key !== 'Escape' || !this.state.open || this.dismissMode() === 'manual') return;
            event.preventDefault();
            this.hide({ restoreFocus: true });
        }, true);
        queueMicrotask(() => queueMicrotask(() => this.initialize()));
    }

    mergeScope() {
        return {
            get open() { return this.state.open; },
            set open(value) {
                if (asOpen(value)) this.show();
                else this.hide();
            },
            show: this.show,
            hide: this.hide,
            toggle: this.toggle,
        };
    }

    initialize() {
        if (this.initialized || !this.el.isConnected) return;
        this.initialized = true;
        this.state.open = this.initialOpen();
        this.startModelEffect();

        const model = this.el._x_model;
        if (model && asOpen(model.get()) !== this.state.open) this.commitOpen();
    }

    initialOpen() {
        const model = this.el._x_model;
        if (model) return asOpen(model.get());
        if (this.attrs.has('open')) return this.attrs.boolean('open');
        return false;
    }

    startModelEffect() {
        const Alpine = globalThis.Alpine;
        if (!Alpine?.effect || !this.el._x_model) return;
        const runner = Alpine.effect(() => {
            const open = asOpen(this.el._x_model?.get());
            if (this.syncingHost) return;
            if (open === this.state.open) return;
            if (open) this.show({ dispatch: false });
            else this.hide({ dispatch: false });
        });
        this.onCleanup(() => Alpine.release?.(runner));
    }

    dismissMode() {
        return String(this.attrs?.get('dismiss') ?? 'auto').toLowerCase() === 'manual'
            ? 'manual'
            : 'auto';
    }

    registerTrigger(trigger) {
        if (!this.triggers.includes(trigger)) this.triggers.push(trigger);
    }

    unregisterTrigger(trigger) {
        const index = this.triggers.indexOf(trigger);
        if (index >= 0) this.triggers.splice(index, 1);
        if (this.activeTrigger === trigger) this.activeTrigger = null;
    }

    show(options) {
        const { dispatch = true, trigger = null } = callOptions(options);
        if (!this.initialized || this.state.open) return false;
        if (trigger) this.activeTrigger = trigger;
        this.state.open = true;
        if (dispatch) {
            this.commitOpen();
            this.dispatchChange();
        }
        return true;
    }

    hide(options) {
        const { dispatch = true, restoreFocus = false } = callOptions(options);
        if (!this.initialized || !this.state.open) return false;
        this.state.open = false;
        if (restoreFocus) this.focusTrigger();
        if (dispatch) {
            this.commitOpen();
            this.dispatchChange();
        }
        return true;
    }

    toggle(options) {
        const normalized = callOptions(options);
        return this.state.open ? this.hide(normalized) : this.show(normalized);
    }

    commitOpen() {
        this.syncingHost = true;
        try {
            this.el._x_model?.set(this.state.open);
            this.el.dispatchEvent(new CustomEvent('input', {
                bubbles: true,
                detail: this.state.open,
            }));
            this.el.dispatchEvent(new CustomEvent('change', {
                bubbles: true,
                detail: this.state.open,
            }));
        } finally {
            this.syncingHost = false;
        }
    }

    dispatchChange() {
        this.el.dispatchEvent(new CustomEvent('dropdownchange', {
            bubbles: true,
            composed: true,
            detail: { open: this.state.open },
        }));
    }

    focusTrigger() {
        const trigger = this.activeTrigger?.el?.isConnected
            ? this.activeTrigger
            : this.triggers.find((entry) => entry.el?.isConnected) ?? null;
        const element = trigger?.el;
        if (typeof element?.focus !== 'function') return;
        try {
            element.focus({ preventScroll: true });
        } catch {
            element.focus();
        }
    }

    attributeChanged(name) {
        if (name === 'open' && this.initialized && !this.el._x_model) {
            if (this.attrs.boolean('open')) this.show();
            else this.hide();
        }
    }

    destroy() {
        this.triggers = [];
        this.activeTrigger = null;
    }
}
