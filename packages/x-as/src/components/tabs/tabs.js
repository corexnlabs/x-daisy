import { Component } from '../../component.js';
import { Host } from '../../host.js';

function directionBetween(previousIndex, index) {
    if (previousIndex < 0 || index < 0 || previousIndex === index) return 'none';
    return index > previousIndex ? 'next' : 'previous';
}

/**
 * Headless tab list. Markup, roles, and classes stay with the consumer.
 */
export class Tabs extends Component {
    setup() {
        this.tabs = [];
        this.initialized = false;
        this.syncingHost = false;
        this.state = this.reactive({
            value: '',
            previousValue: '',
            selectedIndex: -1,
            previousIndex: -1,
            direction: 'none',
            activation: this.activationMode(),
            orientation: this.orientationMode(),
        });
    }

    mount() {
        this.listen(this.el, 'keydown', (event) => this.keydown(event));
        queueMicrotask(() => queueMicrotask(() => this.initialize()));
    }

    mergeScope() {
        return {
            get value() { return this.state.value; },
            set value(value) { this.select(value); },
            get previousValue() { return this.state.previousValue; },
            get selectedIndex() { return this.state.selectedIndex; },
            get previousIndex() { return this.state.previousIndex; },
            get direction() { return this.state.direction; },
            get activation() { return this.state.activation; },
            get orientation() { return this.state.orientation; },
            select: this.select,
            isSelected: this.isSelected,
            next: this.next,
            previous: this.previous,
            first: this.first,
            last: this.last,
        };
    }

    initialize() {
        if (this.initialized || !this.el.isConnected || this.tabs.length === 0) return;
        this.initialized = true;

        const requested = this.initialValue();
        const chosen = this.enabledTabs().find((tab) => tab.key() === requested)
            ?? this.enabledTabs()[0]
            ?? null;
        const value = chosen?.key() ?? '';
        this.state.value = value;
        this.state.selectedIndex = this.indexOf(value);
        this.startModelEffect();

        const model = this.el._x_model;
        if (model && String(model.get() ?? '') !== value) this.commitSelection();
    }

    initialValue() {
        const model = this.el._x_model;
        if (model) {
            const value = String(model.get() ?? '').trim();
            if (value) return value;
        }
        if (this.attrs.has('value')) {
            const value = String(this.attrs.get('value') ?? '').trim();
            if (value) return value;
        }
        const selected = this.tabs.find((tab) => !tab.isDisabled() && tab.el.hasAttribute('selected'));
        return selected?.key() ?? '';
    }

    startModelEffect() {
        const Alpine = globalThis.Alpine;
        if (!Alpine?.effect || !this.el._x_model) return;
        const runner = Alpine.effect(() => {
            const value = this.el._x_model?.get();
            if (this.syncingHost) return;
            if (String(value ?? '') === this.state.value) return;
            this.select(value, { dispatch: false });
        });
        this.onCleanup(() => Alpine.release?.(runner));
    }

    activationMode() {
        return String(this.attrs?.get('activation') ?? 'automatic').toLowerCase() === 'manual'
            ? 'manual'
            : 'automatic';
    }

    orientationMode() {
        return String(this.attrs?.get('orientation') ?? 'horizontal').toLowerCase() === 'vertical'
            ? 'vertical'
            : 'horizontal';
    }

    enabledTabs() {
        return this.tabs.filter((tab) => !tab.isDisabled());
    }

    indexOf(name) {
        return this.tabs.findIndex((tab) => tab.key() === String(name ?? ''));
    }

    isSelected(name) {
        return this.state.value === String(name ?? '');
    }

    registerTab(tab) {
        if (!this.tabs.includes(tab)) {
            this.tabs.push(tab);
            this.tabs.sort((left, right) => {
                if (left.el === right.el) return 0;
                const position = left.el.compareDocumentPosition(right.el);
                if (position & Node.DOCUMENT_POSITION_FOLLOWING) return -1;
                if (position & Node.DOCUMENT_POSITION_PRECEDING) return 1;
                return 0;
            });
        }
        if (this.initialized) this.reconcile();
    }

    unregisterTab(tab) {
        const index = this.tabs.indexOf(tab);
        if (index < 0) return;
        this.tabs.splice(index, 1);
        if (this.initialized) this.reconcile();
    }

    reconcile() {
        if (!this.initialized) return;
        const current = this.enabledTabs().find((tab) => tab.key() === this.state.value);
        if (current) {
            this.state.selectedIndex = this.indexOf(current.key());
            return;
        }
        const fallback = this.enabledTabs()[0] ?? null;
        this.select(fallback?.key() ?? '', { force: true });
    }

    select(name, { direction = null, dispatch = true, force = false } = {}) {
        if (!this.initialized) return false;
        const normalized = String(name ?? '').trim();
        const tab = normalized
            ? this.enabledTabs().find((entry) => entry.key() === normalized) ?? null
            : null;
        if (normalized && !tab) return false;
        if (!force && normalized === this.state.value) return false;

        const previousValue = this.state.value;
        const previousIndex = this.indexOf(previousValue);
        const index = tab ? this.indexOf(tab.key()) : -1;
        this.state.previousValue = previousValue;
        this.state.previousIndex = previousIndex;
        this.state.value = tab?.key() ?? '';
        this.state.selectedIndex = index;
        this.state.direction = direction ?? directionBetween(previousIndex, index);

        if (dispatch) {
            this.commitSelection();
            this.dispatchChange();
        }
        return true;
    }

    commitSelection() {
        this.syncingHost = true;
        this.el.value = this.state.value;
        try {
            this.el._x_model?.set(this.state.value);
            this.el.dispatchEvent(new Event('input', { bubbles: true }));
            this.el.dispatchEvent(new Event('change', { bubbles: true }));
        } finally {
            this.syncingHost = false;
        }
    }

    dispatchChange() {
        this.el.dispatchEvent(new CustomEvent('tabchange', {
            bubbles: true,
            composed: true,
            detail: {
                value: this.state.value,
                previousValue: this.state.previousValue,
                index: this.state.selectedIndex,
                previousIndex: this.state.previousIndex,
                direction: this.state.direction,
            },
        }));
    }

    move(step) {
        const enabled = this.enabledTabs();
        if (!enabled.length) return false;
        const current = enabled.findIndex((tab) => tab.key() === this.state.value);
        const origin = current < 0 ? 0 : current;
        const index = (origin + step + enabled.length) % enabled.length;
        return this.select(enabled[index].key(), {
            direction: step > 0 ? 'next' : 'previous',
        });
    }

    next() {
        return this.move(1);
    }

    previous() {
        return this.move(-1);
    }

    first() {
        const tab = this.enabledTabs()[0];
        return tab ? this.select(tab.key()) : false;
    }

    last() {
        const tab = this.enabledTabs().at(-1);
        return tab ? this.select(tab.key()) : false;
    }

    tabFromEvent(event) {
        let node = event.target instanceof Element ? event.target : event.target?.parentElement ?? null;
        while (node) {
            const tab = Host.from(node)?.component('tab');
            if (tab?.tabsOwner === this) return tab;
            if (node === this.el) return null;
            node = node.parentElement;
        }
        return null;
    }

    focusTab(tab) {
        if (typeof tab?.el?.focus !== 'function') return;
        try {
            tab.el.focus({ preventScroll: true });
        } catch {
            tab.el.focus();
        }
    }

    destination(current, action) {
        const enabled = this.enabledTabs();
        if (!enabled.length) return null;
        if (action === 'first') return enabled[0];
        if (action === 'last') return enabled.at(-1);
        const index = enabled.findIndex((tab) => tab === current);
        const origin = index < 0 ? 0 : index;
        const step = action === 'next' ? 1 : -1;
        return enabled[(origin + step + enabled.length) % enabled.length];
    }

    keydown(event) {
        const tab = this.tabFromEvent(event);
        if (!tab || tab.isDisabled()) return;

        const vertical = this.state.orientation === 'vertical';
        let action = null;
        if (event.key === (vertical ? 'ArrowDown' : 'ArrowRight')) action = 'next';
        if (event.key === (vertical ? 'ArrowUp' : 'ArrowLeft')) action = 'previous';
        if (event.key === 'Home') action = 'first';
        if (event.key === 'End') action = 'last';

        if (action) {
            event.preventDefault();
            const target = this.destination(tab, action);
            this.focusTab(target);
            if (this.state.activation === 'automatic' && target) {
                const direction = action === 'next' || action === 'previous' ? action : null;
                this.select(target.key(), { direction });
            }
            return;
        }

        if (this.state.activation === 'manual' && (event.key === 'Enter' || event.key === ' ')) {
            event.preventDefault();
            this.select(tab.key());
        }
    }

    attributeChanged(name) {
        if (name === 'activation') this.state.activation = this.activationMode();
        if (name === 'orientation') this.state.orientation = this.orientationMode();
        if (name === 'value' && this.initialized && !this.el._x_model) {
            this.select(this.attrs.get('value'));
        }
    }

    destroy() {
        this.tabs = [];
    }
}
