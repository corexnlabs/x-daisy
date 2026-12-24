import { Component } from '../../component.js';

/** Opens and closes an ancestor dropdown. The consumer supplies the control and its classes. */
export class DropdownTrigger extends Component {
    setup() {
        this.dropdown = null;
        this.ownerErrorReported = false;
        this.suppressClick = false;
        this.state = this.reactive({
            disabled: this.isDisabled(),
        });
    }

    mount() {
        this.connectOwner();
        this.listen(this.el, 'keydown', (event) => {
            if ((event.key !== 'Enter' && event.key !== ' ') || event.repeat) return;
            if (this.isDisabled() || !this.dropdown) return;
            event.preventDefault();
            this.suppressClick = true;
            this.toggle();
        });
        this.listen(this.el, 'keyup', (event) => {
            if (event.key !== 'Enter' && event.key !== ' ') return;
            queueMicrotask(() => {
                this.suppressClick = false;
            });
        });
        this.listen(this.el, 'click', (event) => {
            if (this.suppressClick) {
                this.suppressClick = false;
                event.preventDefault();
                return;
            }
            if (this.isDisabled() || !this.dropdown) return;
            event.preventDefault();
            this.toggle();
        });
        queueMicrotask(() => {
            if (!this.el.isConnected || this.dropdown || this.ownerErrorReported) return;
            this.ownerErrorReported = true;
            console.error("Component 'dropdown-trigger' requires an ancestor component 'dropdown'.");
        });
    }

    mergeScope() {
        return {
            get open() { return this.dropdown?.state.open ?? false; },
            get disabled() { return this.state.disabled; },
            toggle: this.toggle,
        };
    }

    isDisabled() {
        return this.attrs.boolean('disabled') || this.el.hasAttribute('disabled');
    }

    connectOwner() {
        const next = this.owner('dropdown');
        if (next === this.dropdown) return Boolean(next);
        this.dropdown?.unregisterTrigger(this);
        this.dropdown = next;
        if (!next) return false;
        next.registerTrigger(this);
        return true;
    }

    toggle() {
        if (this.isDisabled() || !this.dropdown) return false;
        return this.dropdown.toggle({ trigger: this });
    }

    attributeChanged(name) {
        if (name === 'disabled') this.state.disabled = this.isDisabled();
    }

    destroy() {
        this.dropdown?.unregisterTrigger(this);
        this.dropdown = null;
    }
}
