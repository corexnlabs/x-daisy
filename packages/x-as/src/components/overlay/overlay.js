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
        this.anchorWatching = false;
        this.ignoreNextClose = false;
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

    panelAnchored() {
        return Boolean(this.panel?.isAnchored?.());
    }

    nativePanelOpen() {
        return Boolean(this.panel?.el?.open);
    }

    reconcile(width = this.displayWidth()) {
        const next = this.desiredPresentation(width);
        if (next === this.state.presentation) return false;

        const previous = this.state.presentation;
        const wasOpen = this.state.open;
        const focused = this.el.ownerDocument.activeElement;
        const focusWasInPanel = wasOpen && this.panel?.el.contains(focused);
        if (wasOpen && this.nativePanelOpen()) this.leaveDialog();
        this.state.presentation = next;
        if (wasOpen && next === 'dialog') this.enterDialog();
        if (wasOpen && next === 'dropdown' && this.panelAnchored()) this.enterAnchoredDropdown();
        if (focusWasInPanel && focused.isConnected) focused.focus({ preventScroll: true });
        this.dispatchPresentation(previous, next);
        return true;
    }

    prepareIgnoredClose() {
        this.ignoreNextClose = true;
    }

    takeIgnoredClose() {
        if (!this.ignoreNextClose) return false;
        this.ignoreNextClose = false;
        return true;
    }

    leaveDialog() {
        const panel = this.panel?.el;
        if (!panel?.open) return;
        this.transitioning = true;
        this.prepareIgnoredClose();
        try {
            panel.close();
        } catch {
            this.ignoreNextClose = false;
            // The presentation change still proceeds. Open state stays put.
        } finally {
            this.transitioning = false;
        }
    }

    enterDialog() {
        const panel = this.panelElement();
        if (!panel || panel.open) return false;
        this.clearAnchor(panel);
        try {
            panel.showModal();
        } catch {
            return false;
        }
        return Boolean(panel.open);
    }

    enterAnchoredDropdown() {
        const panel = this.panelElement();
        if (!panel || panel.open) return false;
        if (!this.openNonModal(panel)) return false;
        this.placePanel(panel);
        this.ensureAnchorWatch();
        return true;
    }

    openNonModal(panel) {
        try {
            if (typeof panel.show === 'function') panel.show();
            else panel.setAttribute('open', '');
        } catch {
            panel.setAttribute('open', '');
        }
        return Boolean(panel.open || panel.hasAttribute('open'));
    }

    show(options) {
        const { dispatch = true, trigger = null } = callOptions(options);
        if (!this.initialized || this.state.open) return false;
        if (trigger) this.activeTrigger = trigger;
        if (this.state.presentation === 'dialog') {
            if (!this.enterDialog()) return false;
        } else if (this.panelAnchored()) {
            if (!this.enterAnchoredDropdown()) return false;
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
        this.ignoreNextClose = false;
        if (this.state.presentation === 'dialog' || (this.panelAnchored() && this.nativePanelOpen())) {
            const panel = this.panelElement();
            if (!panel) return false;
            this.closeDispatch = dispatch;
            this.clearAnchor(panel);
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

    anchorElement() {
        const active = this.activeTrigger?.el;
        if (active?.isConnected) return active;
        return this.triggers.find((entry) => entry.el?.isConnected)?.el ?? null;
    }

    ensureAnchorWatch() {
        if (this.anchorWatching) return;
        this.anchorWatching = true;
        const refresh = () => this.refreshAnchor();
        this.listen(this.el.ownerDocument, 'scroll', refresh, true);
        this.listen(window, 'resize', refresh);
    }

    refreshAnchor() {
        if (!this.state.open || this.state.presentation !== 'dropdown' || !this.panelAnchored()) return;
        const panel = this.panel?.el;
        if (panel) this.placePanel(panel);
    }

    placePanel(panel) {
        const trigger = this.anchorElement();
        if (!trigger || typeof trigger.getBoundingClientRect !== 'function') return;
        const rect = trigger.getBoundingClientRect();
        const gap = 4;
        if (panel.hasAttribute('natural-width')) {
            this.placeNaturalPanel(panel, rect, gap);
            return;
        }
        const height = typeof panel.getBoundingClientRect === 'function'
            ? panel.getBoundingClientRect().height
            : 0;
        const spaceBelow = window.innerHeight - rect.bottom;
        const spaceAbove = rect.top;
        const placeAbove = height + gap > spaceBelow && spaceAbove > spaceBelow;
        panel.style.position = 'fixed';
        panel.style.margin = '0';
        panel.style.width = `${rect.width}px`;
        panel.style.left = `${rect.left}px`;
        panel.style.right = 'auto';
        panel.style.bottom = 'auto';
        panel.style.top = placeAbove
            ? `${Math.max(0, rect.top - height - gap)}px`
            : `${rect.bottom + gap}px`;
    }

    placeNaturalPanel(panel, rect, gap) {
        const margin = 8;
        const viewportWidth = document.documentElement.clientWidth || window.innerWidth;
        const viewportHeight = window.innerHeight;
        panel.style.position = 'fixed';
        panel.style.margin = '0';
        panel.style.width = '';
        panel.style.right = 'auto';
        panel.style.bottom = 'auto';
        panel.style.maxHeight = '';
        const bounds = panel.getBoundingClientRect();
        const above = Math.max(0, rect.top - gap - margin);
        const below = Math.max(0, viewportHeight - rect.bottom - gap - margin);
        const placeAbove = bounds.height > below && above > below;
        const available = placeAbove ? above : below;
        const start = panel.closest('[dir]')?.dir === 'rtl' ? rect.right - bounds.width : rect.left;
        panel.style.maxHeight = `${available}px`;
        panel.style.left = `${Math.max(margin, Math.min(start, viewportWidth - bounds.width - margin))}px`;
        panel.style.top = `${placeAbove ? rect.top - gap - Math.min(bounds.height, available) : rect.bottom + gap}px`;
    }

    clearAnchor(panel) {
        if (!panel?.style) return;
        panel.style.position = '';
        panel.style.margin = '';
        panel.style.width = '';
        panel.style.left = '';
        panel.style.right = '';
        panel.style.top = '';
        if (panel.hasAttribute('natural-width')) panel.style.maxHeight = '';
        panel.style.bottom = '';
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
        if (this.state.open && this.state.presentation === 'dropdown' && this.panelAnchored()) {
            this.clearAnchor(this.panel?.el);
        }
        this.panel = null;
        this.triggers = [];
        this.activeTrigger = null;
    }
}
