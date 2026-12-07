import { Component } from '../../component.js';

function closesDialog(form) {
    const method = form.getAttribute?.('method') || form.method || '';
    return String(method).toLowerCase() === 'dialog';
}

/** The native dialog an overlay shows while its presentation is dialog. */
export class OverlayPanel extends Component {
    setup() {
        this.overlay = null;
        this.ownerErrorReported = false;
    }

    mount() {
        if (this.el.localName !== 'dialog') {
            console.error("Component 'overlay-panel' requires a <dialog> element.");
            return;
        }
        this.connectOwner();
        this.listen(this.el, 'close', () => {
            this.overlay?.finishClose();
        });
        this.listen(this.el, 'cancel', (event) => {
            if (this.overlay?.dismissMode() === 'manual') event.preventDefault();
        });
        this.listen(this.el, 'submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !closesDialog(form)) return;
            event.preventDefault();
            if (this.overlay?.dismissMode() === 'manual') return;
            this.overlay?.close();
        });
        queueMicrotask(() => {
            if (!this.el.isConnected || this.overlay || this.ownerErrorReported) return;
            this.ownerErrorReported = true;
            console.error("Component 'overlay-panel' requires an ancestor component 'overlay'.");
        });
    }

    connectOwner() {
        const next = this.owner('overlay');
        if (next === this.overlay) return Boolean(next);
        this.overlay?.unregisterPanel(this);
        this.overlay = next;
        if (!next) return false;
        next.registerPanel(this);
        return true;
    }

    destroy() {
        this.overlay?.unregisterPanel(this);
        this.overlay = null;
    }
}
