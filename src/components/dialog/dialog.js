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

function closeRequest(value, options) {
    if (typeof value === 'string' || typeof value === 'number') {
        return { returnValue: String(value), ...callOptions(options) };
    }
    return callOptions(value);
}

/**
 * Headless modal layer. The descendant dialog element does the showing.
 * Markup, roles, and classes stay with the consumer.
 */
export class Dialog extends Component {
    setup() {
        this.panel = null;
        this.triggers = [];
        this.activeTrigger = null;
        this.initialized = false;
        this.syncingHost = false;
        this.closeDispatch = true;
        this.missingPanelReported = false;
        this.state = this.reactive({
            open: false,
            returnValue: '',
        });
    }

    mount() {
        this.listen(this.el.ownerDocument, 'keydown', (event) => {
            if (event.key !== 'Escape' || !this.state.open) return;
            event.preventDefault();
            if (this.dismissMode() === 'manual') return;
            this.close();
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
            get returnValue() { return this.state.returnValue; },
            show: this.show,
            hide: this.hide,
            close: this.close,
            toggle: this.toggle,
        };
    }

    initialize() {
        if (this.initialized || !this.el.isConnected) return;
        this.initialized = true;
        if (this.initialOpen()) this.show({ dispatch: false });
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

    registerPanel(panel) {
        this.panel = panel;
    }

    unregisterPanel(panel) {
        if (this.panel === panel) this.panel = null;
    }

    registerTrigger(trigger) {
        if (!this.triggers.includes(trigger)) this.triggers.push(trigger);
    }

    unregisterTrigger(trigger) {
        const index = this.triggers.indexOf(trigger);
        if (index >= 0) this.triggers.splice(index, 1);
        if (this.activeTrigger === trigger) this.activeTrigger = null;
    }

    panelElement() {
        const panel = this.panel?.el;
        if (!panel?.isConnected || typeof panel.showModal !== 'function') {
            if (!this.missingPanelReported) {
                this.missingPanelReported = true;
                console.error("Component 'dialog' requires a descendant component 'dialog-panel'.");
            }
            return null;
        }
        return panel;
    }

    show(options) {
        const { dispatch = true, trigger = null } = callOptions(options);
        if (!this.initialized || this.state.open) return false;
        const panel = this.panelElement();
        if (!panel || panel.open) return false;
        if (trigger) this.activeTrigger = trigger;
        try {
            panel.showModal();
        } catch {
            return false;
        }
        if (!panel.open) return false;
        this.state.open = true;
        if (dispatch) {
            this.commitOpen();
            this.dispatchChange();
        }
        return true;
    }

    hide(value, options) {
        return this.close(value, options);
    }

    close(value, options) {
        return this.requestClose(closeRequest(value, options));
    }

    toggle(options) {
        const normalized = callOptions(options);
        return this.state.open ? this.requestClose(normalized) : this.show(normalized);
    }

    requestClose({ returnValue, dispatch = true } = {}) {
        if (!this.initialized || !this.state.open) return false;
        const panel = this.panelElement();
        if (!panel) return false;
        this.closeDispatch = dispatch;
        try {
            if (returnValue === undefined) panel.close();
            else panel.close(returnValue);
        } catch {
            this.closeDispatch = true;
            return false;
        }
        if (this.state.open) this.finishClose();
        return true;
    }

    finishClose() {
        if (!this.state.open) return false;
        this.state.open = false;
        this.state.returnValue = String(this.panel?.el?.returnValue ?? '');
        this.focusTrigger();
        const dispatch = this.closeDispatch !== false;
        this.closeDispatch = true;
        if (dispatch) {
            this.commitOpen();
            this.dispatchChange();
        }
        return true;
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
        this.el.dispatchEvent(new CustomEvent('dialogchange', {
            bubbles: true,
            composed: true,
            detail: {
                open: this.state.open,
                returnValue: this.state.returnValue,
            },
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
        this.panel = null;
        this.triggers = [];
        this.activeTrigger = null;
    }
}
