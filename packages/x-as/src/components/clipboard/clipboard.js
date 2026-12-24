import { Component } from '../../component.js';

export class Clipboard extends Component {
    setup() {
        this.state = this.reactive({ status: 'idle' });
        this.request = 0;
        this.feedbackTimer = null;
    }

    mount() {
        this.listen(this.el, 'click', (event) => {
            const trigger = this.el.querySelector('[data-clipboard-trigger]');
            if (!event.defaultPrevented && trigger?.contains(event.target)) this.copy();
        });
    }

    mergeScope() {
        return {
            get status() { return this.state.status; },
            copy: () => this.copy(),
        };
    }

    async copy() {
        const request = ++this.request;
        clearTimeout(this.feedbackTimer);
        this.state.status = 'copying';

        let status;
        try {
            const source = this.el.querySelector('[data-clipboard-source]');
            const clipboard = this.el.ownerDocument.defaultView?.navigator.clipboard;
            if (!source || !clipboard?.writeText) throw new Error('Clipboard unavailable');
            await clipboard.writeText(source.textContent);
            status = 'copied';
        } catch {
            status = 'failed';
        }

        if (request !== this.request) return false;
        this.state.status = status;
        this.feedbackTimer = setTimeout(() => { this.state.status = 'idle'; }, 2500);
        return status === 'copied';
    }

    destroy() {
        this.request++;
        clearTimeout(this.feedbackTimer);
    }
}
