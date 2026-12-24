import { Component } from '../../component.js';

/** Opens an ancestor dialog. The consumer supplies the control and its classes. */
export class DialogTrigger extends Component {
    setup() {
        this.dialog = null;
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
            if (this.isDisabled() || !this.dialog) return;
            event.preventDefault();
            this.suppressClick = true;
            this.show();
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
            if (this.isDisabled() || !this.dialog) return;
            event.preventDefault();
            this.show();
        });
        queueMicrotask(() => {
            if (!this.el.isConnected || this.dialog || this.ownerErrorReported) return;
            this.ownerErrorReported = true;
            console.error("Component 'dialog-trigger' requires an ancestor component 'dialog'.");
        });
    }

    mergeScope() {
        return {
            get open() { return this.dialog?.state.open ?? false; },
            get disabled() { return this.state.disabled; },
            show: this.show,
        };
    }

    isDisabled() {
        return this.attrs.boolean('disabled') || this.el.hasAttribute('disabled');
    }

    connectOwner() {
        const next = this.owner('dialog');
        if (next === this.dialog) return Boolean(next);
        this.dialog?.unregisterTrigger(this);
        this.dialog = next;
        if (!next) return false;
        next.registerTrigger(this);
        return true;
    }

    show() {
        if (this.isDisabled() || !this.dialog) return false;
        return this.dialog.show({ trigger: this });
    }

    attributeChanged(name) {
        if (name === 'disabled') this.state.disabled = this.isDisabled();
    }

    destroy() {
        this.dialog?.unregisterTrigger(this);
        this.dialog = null;
    }
}
