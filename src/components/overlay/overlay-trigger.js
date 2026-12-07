import { Component } from '../../component.js';

/** Opens and closes an ancestor overlay. The consumer supplies the control and its classes. */
export class OverlayTrigger extends Component {
    setup() {
        this.overlay = null;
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
            if (this.isDisabled() || !this.overlay) return;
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
            if (this.isDisabled() || !this.overlay) return;
            event.preventDefault();
            this.toggle();
        });
        queueMicrotask(() => {
            if (!this.el.isConnected || this.overlay || this.ownerErrorReported) return;
            this.ownerErrorReported = true;
            console.error("Component 'overlay-trigger' requires an ancestor component 'overlay'.");
        });
    }

    mergeScope() {
        return {
            get open() { return this.overlay?.state.open ?? false; },
            get disabled() { return this.state.disabled; },
            toggle: this.toggle,
        };
    }

    isDisabled() {
        return this.attrs.boolean('disabled') || this.el.hasAttribute('disabled');
    }

    connectOwner() {
        const next = this.owner('overlay');
        if (next === this.overlay) return Boolean(next);
        this.overlay?.unregisterTrigger(this);
        this.overlay = next;
        if (!next) return false;
        next.registerTrigger(this);
        return true;
    }

    toggle() {
        if (this.isDisabled() || !this.overlay) return false;
        return this.overlay.toggle({ trigger: this });
    }

    attributeChanged(name) {
        if (name === 'disabled') this.state.disabled = this.isDisabled();
    }

    destroy() {
        this.overlay?.unregisterTrigger(this);
        this.overlay = null;
    }
}
