import { Component } from '../../component.js';

/** One tab trigger. The consumer supplies the button and its classes. */
export class Tab extends Component {
    setup() {
        this.tabsOwner = null;
        this.ownerErrorReported = false;
        this.state = this.reactive({
            name: this.readName(),
            disabled: this.isDisabled(),
        });
    }

    mount() {
        this.connectOwner();
        queueMicrotask(() => {
            if (!this.el.isConnected || this.tabsOwner || this.ownerErrorReported) return;
            this.ownerErrorReported = true;
            console.error("Component 'tab' requires an ancestor component 'tabs'.");
        });
    }

    mergeScope() {
        return {
            get name() { return this.state.name; },
            get selected() { return this.tabsOwner?.isSelected(this.state.name) ?? false; },
            get disabled() { return this.state.disabled; },
            select: this.select,
        };
    }

    readName() {
        return String(this.attrs.get('name') ?? '').trim();
    }

    key() {
        return this.state?.name ?? this.readName();
    }

    isDisabled() {
        return this.attrs.boolean('disabled') || this.el.hasAttribute('disabled');
    }

    connectOwner() {
        const next = this.owner('tabs');
        if (next === this.tabsOwner) return Boolean(next);
        this.tabsOwner?.unregisterTab(this);
        this.tabsOwner = next;
        if (!next) return false;
        next.registerTab(this);
        return true;
    }

    select() {
        if (this.isDisabled()) return false;
        return this.tabsOwner?.select(this.key()) ?? false;
    }

    attributeChanged(name) {
        if (name === 'name') this.state.name = this.readName();
        if (name === 'disabled') {
            this.state.disabled = this.isDisabled();
            this.tabsOwner?.reconcile();
        }
    }

    destroy() {
        this.tabsOwner?.unregisterTab(this);
        this.tabsOwner = null;
    }
}
