import { Component } from '../../component.js';

function closesDialog(form) {
    const method = form.getAttribute?.('method') || form.method || '';
    return String(method).toLowerCase() === 'dialog';
}

/** The native dialog a headless dialog shows and closes. */
export class DialogPanel extends Component {
    setup() {
        this.dialog = null;
        this.ownerErrorReported = false;
    }

    mount() {
        if (this.el.localName !== 'dialog') {
            console.error("Component 'dialog-panel' requires a <dialog> element.");
            return;
        }
        this.connectOwner();
        this.listen(this.el, 'close', () => {
            this.dialog?.finishClose();
        });
        this.listen(this.el, 'cancel', (event) => {
            if (this.dialog?.dismissMode() === 'manual') event.preventDefault();
        });
        this.listen(this.el, 'submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !closesDialog(form)) return;
            event.preventDefault();
            if (this.dialog?.dismissMode() === 'manual') return;
            this.dialog?.close();
        });
        queueMicrotask(() => {
            if (!this.el.isConnected || this.dialog || this.ownerErrorReported) return;
            this.ownerErrorReported = true;
            console.error("Component 'dialog-panel' requires an ancestor component 'dialog'.");
        });
    }

    connectOwner() {
        const next = this.owner('dialog');
        if (next === this.dialog) return Boolean(next);
        this.dialog?.unregisterPanel(this);
        this.dialog = next;
        if (!next) return false;
        next.registerPanel(this);
        return true;
    }

    destroy() {
        this.dialog?.unregisterPanel(this);
        this.dialog = null;
        if (this.el.open) this.el.close();
    }
}
