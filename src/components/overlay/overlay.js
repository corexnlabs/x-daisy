import { Component } from '../../component.js';
import { display } from '../../display/display.js';

const MODES = new Set(['adaptive', 'dropdown', 'dialog']);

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

function normalizeMode(value) {
    const mode = String(value ?? 'adaptive').trim().toLowerCase();
    return MODES.has(mode) ? mode : 'adaptive';
}

/**
 * Headless layer that resolves to a dropdown or a dialog.
 * Markup, roles, and classes stay with the consumer.
 */
export class Overlay extends Component {
    setup() {
        this.panel = null;
        this.triggers = [];
        this.activeTrigger = null;
        this.initialized = false;
        this.syncingHost = false;
        this.transitioning = false;
        this.closeDispatch = true;
        this.missingPanelReported = false;
        this.state = this.reactive({
            open: false,
            returnValue: '',
            mode: 'adaptive',
            breakpoint: null,
            presentation: 'dropdown',
        });
        this.state.mode = this.readMode();
        this.state.breakpoint = this.readBreakpoint();
        this.state.presentation = this.desiredPresentation(this.displayWidth());
    }

    mount() {
        this.listen(this.el.ownerDocument, 'pointerdown', (event) => {
            if (!this.state.open || this.state.presentation !== 'dropdown') return;
            if (this.dismissMode() === 'manual') return;
            const target = event.target;
            if (target instanceof Node && this.el.contains(target)) return;
            this.hide();
        });
        this.listen(this.el.ownerDocument, 'keydown', (event) => {
            if (event.key !== 'Escape' || !this.state.open) return;
            if (this.state.presentation === 'dialog') {
                event.preventDefault();
                if (this.dismissMode() === 'manual') return;
                this.close();
                return;
            }
            if (this.dismissMode() === 'manual') return;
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
            get mode() { return this.state.mode; },
            set mode(value) { this.setMode(value); },
            get breakpoint() { return this.breakpointValue(); },
            set breakpoint(value) { this.setBreakpoint(value); },
            get presentation() { return this.state.presentation; },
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
        this.state.mode = this.readMode();
        this.state.breakpoint = this.readBreakpoint();
        this.reconcile(this.displayWidth());
        if (this.initialOpen()) this.show({ dispatch: false });
        this.startModelEffect();
        this.startDisplayEffect();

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

    startDisplayEffect() {
        const Alpine = globalThis.Alpine;
        if (!Alpine?.effect) return;
        const runner = Alpine.effect(() => {
            const width = this.displayWidth();
            if (!this.initialized || !this.el.isConnected) return;
            this.reconcile(width);
        });
        this.onCleanup(() => Alpine.release?.(runner));
    }

    readMode() {
        return normalizeMode(this.attrs?.get('mode') ?? 'adaptive');
    }

    readBreakpoint() {
        const value = this.attrs?.get('breakpoint');
        if (value == null || String(value).trim() === '') return null;
        return String(value).trim();
    }

    breakpointValue() {
        if (this.state.breakpoint != null && this.state.breakpoint !== '') return this.state.breakpoint;
        try {
            return display.state.mobileBreakpoint;
        } catch {
            return 'lg';
        }
    }

    breakpointPixels() {
        const value = this.breakpointValue();
        const text = String(value);
        const numeric = Number.parseFloat(text.replace(/px$/i, ''));
        if (Number.isFinite(numeric) && /^\d+(?:\.\d+)?(?:px)?$/i.test(text)) {
            return Math.max(0, numeric);
        }

        try {
            const { thresholds, mobileBreakpoint } = display.state;
            return thresholds[text]
                ?? thresholds[mobileBreakpoint]
                ?? 1024;
        } catch {
            return 1024;
        }
    }

    displayWidth() {
        try {
            return display.state.width;
        } catch {
            return 0;
        }
    }

    desiredPresentation(width = this.displayWidth()) {
        if (this.state.mode === 'dropdown' || this.state.mode === 'dialog') return this.state.mode;
        return width >= this.breakpointPixels() ? 'dropdown' : 'dialog';
    }

    setMode(value) {
        const mode = normalizeMode(value);
        if (this.el.getAttribute('mode') !== mode) {
            this.host.mutate((element) => element.setAttribute('mode', mode));
        }
        this.state.mode = mode;
        if (this.initialized) this.reconcile();
    }

    setBreakpoint(value) {
        const next = value == null || String(value).trim() === '' ? null : String(value).trim();
        this.host.mutate((element) => {
            if (next == null) element.removeAttribute('breakpoint');
            else element.setAttribute('breakpoint', next);
        });
        this.state.breakpoint = next;
        if (this.initialized) this.reconcile();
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
                console.error("Component 'overlay' requires a descendant component 'overlay-panel'.");
            }
            return null;
        }
        return panel;
    }

    reconcile(width = this.displayWidth()) {
        const next = this.desiredPresentation(width);
        if (next === this.state.presentation) return false;

        const previous = this.state.presentation;
        const wasOpen = this.state.open;
        if (wasOpen && previous === 'dialog') this.leaveDialog();
        this.state.presentation = next;
        if (wasOpen && next === 'dialog') this.enterDialog();
        this.dispatchPresentation(previous, next);
        return true;
    }

    leaveDialog() {
        const panel = this.panel?.el;
        if (!panel?.open) return;
        this.transitioning = true;
        try {
            panel.close();
        } catch {
            // The presentation change still proceeds. Open state stays put.
        } finally {
            this.transitioning = false;
        }
    }

    enterDialog() {
        const panel = this.panelElement();
        if (!panel || panel.open) return false;
        try {
            panel.showModal();
        } catch {
            return false;
        }
        return Boolean(panel.open);
    }

    show(options) {
        const { dispatch = true, trigger = null } = callOptions(options);
        if (!this.initialized || this.state.open) return false;
        if (trigger) this.activeTrigger = trigger;
        if (this.state.presentation === 'dialog') {
            const panel = this.panelElement();
            if (!panel || panel.open) return false;
            try {
                panel.showModal();
            } catch {
                return false;
            }
            if (!panel.open) return false;
        }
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
        const request = closeRequest(value, options);
        if (this.state.presentation !== 'dialog') request.returnValue = undefined;
        return this.requestClose(request);
    }

    toggle(options) {
        const normalized = callOptions(options);
        return this.state.open ? this.requestClose(normalized) : this.show(normalized);
    }

    requestClose({ returnValue, dispatch = true, restoreFocus = false } = {}) {
        if (!this.initialized || !this.state.open || this.transitioning) return false;
        if (this.state.presentation === 'dialog') {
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

        this.state.open = false;
        if (restoreFocus) this.focusTrigger();
        if (dispatch) {
            this.commitOpen();
            this.dispatchChange();
        }
        return true;
    }

    finishClose() {
        if (this.transitioning || !this.state.open) return false;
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
        this.el.dispatchEvent(new CustomEvent('overlaychange', {
            bubbles: true,
            composed: true,
            detail: {
                open: this.state.open,
                presentation: this.state.presentation,
                returnValue: this.state.returnValue,
            },
        }));
    }

    dispatchPresentation(oldPresentation, newPresentation) {
        this.el.dispatchEvent(new CustomEvent('presentationchange', {
            bubbles: true,
            composed: true,
            detail: { oldPresentation, newPresentation },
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
        if (!this.initialized) return;
        if (name === 'mode') {
            const mode = this.readMode();
            if (mode === this.state.mode) return;
            this.state.mode = mode;
            this.reconcile();
            return;
        }
        if (name === 'breakpoint') {
            const breakpoint = this.readBreakpoint();
            if (breakpoint === this.state.breakpoint) return;
            this.state.breakpoint = breakpoint;
            this.reconcile();
            return;
        }
        if (name === 'open' && !this.el._x_model) {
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
