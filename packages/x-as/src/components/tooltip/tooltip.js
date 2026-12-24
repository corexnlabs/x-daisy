import { Component } from '../../component.js';

const CLOSE_GRACE_MS = 120;
const activeTooltips = new WeakMap();
let nextTooltipId = 0;

export class Tooltip extends Component {
    setup() {
        this.trigger = null;
        this.content = null;
        this.state = this.reactive({ open: false });
        this.interactions = new Set();
        this.dismissed = false;
        this.closeTimer = null;
    }

    mount() {
        const document = this.el.ownerDocument;
        this.listen(document.defaultView, 'keydown', (event) => {
            if (event.key !== 'Escape' || activeTooltips.get(document) !== this) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            this.dismiss();
        }, true);

        this.connectParts();
        const observer = new MutationObserver(() => this.connectParts());
        observer.observe(this.el, { childList: true });
        this.onCleanup(() => observer.disconnect());
    }

    mergeScope() {
        return {
            get open() { return this.state.open; },
        };
    }

    connectParts() {
        const trigger = this.el.querySelector(':scope > [data-tooltip-trigger]');
        const content = this.el.querySelector(':scope > [data-tooltip-content]');
        if (trigger === this.trigger && content === this.content) return;

        this.disconnectParts();
        if (!trigger || !content) return;
        this.trigger = trigger;
        this.content = content;
        this.content.hidden = true;

        const document = this.el.ownerDocument;
        if (!content.id) {
            do {
                this.generatedId = `x-as-tooltip-${++nextTooltipId}`;
            } while (document.getElementById(this.generatedId));
            content.id = this.generatedId;
        }
        this.tooltipId = content.id;
        this.addedRole = !content.hasAttribute('role');
        if (this.addedRole) content.setAttribute('role', 'tooltip');

        const descriptions = this.descriptionIds();
        this.addedDescription = !descriptions.has(this.tooltipId);
        if (this.addedDescription) {
            descriptions.add(this.tooltipId);
            trigger.setAttribute('aria-describedby', [...descriptions].join(' '));
        }

        this.parts = new AbortController();
        const options = { signal: this.parts.signal };
        for (const [element, interaction] of [[trigger, 'trigger'], [content, 'content']]) {
            element.addEventListener('pointerenter', (event) => {
                if (event.pointerType !== 'touch') this.enter(interaction);
            }, options);
            element.addEventListener('pointerleave', (event) => {
                if (event.pointerType !== 'touch') this.leave(interaction);
            }, options);
        }
        trigger.addEventListener('focusin', () => this.enter('focus'), options);
        trigger.addEventListener('focusout', (event) => {
            if (!trigger.contains(event.relatedTarget)) this.leave('focus');
        }, options);

        if (trigger.contains(document.activeElement)) this.enter('focus');
    }

    descriptionIds() {
        const value = this.trigger.getAttribute('aria-describedby') ?? '';
        return new Set(value.split(/\s+/).filter(Boolean));
    }

    enter(interaction) {
        this.interactions.add(interaction);
        clearTimeout(this.closeTimer);
        if (this.dismissed || this.state.open || this.trigger.matches(':disabled')) return;

        const document = this.el.ownerDocument;
        activeTooltips.get(document)?.dismiss();
        activeTooltips.set(document, this);
        this.content.hidden = false;
        this.el.setAttribute('data-tooltip-open', '');
        this.state.open = true;
    }

    leave(interaction) {
        this.interactions.delete(interaction);
        if (this.interactions.size > 0) return;

        this.dismissed = false;
        if (!this.state.open) return;
        clearTimeout(this.closeTimer);
        this.closeTimer = setTimeout(() => this.close(), CLOSE_GRACE_MS);
    }

    close() {
        clearTimeout(this.closeTimer);
        if (!this.state.open) return;
        const document = this.el.ownerDocument;
        if (activeTooltips.get(document) === this) activeTooltips.delete(document);
        this.el.removeAttribute('data-tooltip-open');
        this.content.hidden = true;
        this.state.open = false;
    }

    dismiss() {
        this.interactions.delete('content');
        this.dismissed = this.interactions.size > 0;
        this.close();
    }

    disconnectParts() {
        this.close();
        this.parts?.abort();
        this.interactions.clear();
        this.dismissed = false;
        if (!this.trigger) return;

        if (this.addedDescription) {
            const descriptions = this.descriptionIds();
            descriptions.delete(this.tooltipId);
            if (descriptions.size) {
                this.trigger.setAttribute('aria-describedby', [...descriptions].join(' '));
            } else {
                this.trigger.removeAttribute('aria-describedby');
            }
        }
        if (this.generatedId && this.content.id === this.generatedId) this.content.removeAttribute('id');
        if (this.addedRole && this.content.getAttribute('role') === 'tooltip') this.content.removeAttribute('role');
        this.generatedId = null;
        this.trigger = null;
        this.content = null;
    }

    destroy() {
        this.disconnectParts();
    }
}
