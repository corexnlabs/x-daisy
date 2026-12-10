import { Component } from '../../component.js';

export class Drawer extends Component {
    setup() {
        this.state = this.reactive({ open: false, pinned: false });
    }

    mount() {
        this.connectParts();
        this.listen(this.el, 'change', (event) => {
            if (event.target === this.toggle) this.sync(true);
        });
        this.listen(this.el, 'click', (event) => {
            if (this.closeButton && event.target.closest('[data-drawer-close]') === this.closeButton) this.close();
        });
        this.listen(this.el, 'keydown', (event) => {
            if (event.key !== 'Escape' || event.defaultPrevented || !this.state.open || this.state.pinned) return;
            event.preventDefault();
            event.stopPropagation();
            this.close();
        });
        this.listen(this.el.ownerDocument.defaultView, 'resize', () => this.sync());
        const observer = new MutationObserver((records) => {
            if (records.some(({ type }) => type === 'childList')) this.connectParts();

            // A server render can patch these attributes on the same elements.
            if (records.some(({ target, attributeName }) =>
                (target === this.panel && attributeName === 'inert')
                || (target === this.closeButton && attributeName === 'hidden')
            )) this.syncPanelState();
        });
        observer.observe(this.el, {
            childList: true,
            subtree: true,
            attributeFilter: ['hidden', 'inert'],
        });
        this.onCleanup(() => observer.disconnect());
    }

    mergeScope() {
        return {
            get open() { return this.state.open; },
            get pinned() { return this.state.pinned; },
            show: () => this.show(),
            close: () => this.close(),
        };
    }

    connectParts() {
        const toggle = this.el.querySelector(':scope > input[data-drawer-toggle]');
        const panel = this.el.querySelector('[data-drawer-panel]');
        const closeButton = panel?.querySelector('[data-drawer-close]');
        if (toggle === this.toggle && panel === this.panel && closeButton === this.closeButton) return;

        this.toggle = toggle;
        this.panel = panel;
        this.closeButton = closeButton;
        this.sync();
    }

    sync(moveFocus = false) {
        if (!this.toggle || !this.panel) return;

        const window = this.el.ownerDocument.defaultView;
        const pinned = window.getComputedStyle(this.toggle).display === 'none';
        const wasOpen = this.state.open;
        this.state.pinned = pinned;
        this.state.open = pinned || this.toggle.checked;
        this.syncPanelState();

        if (pinned || wasOpen === this.state.open) return;
        if (this.state.open && moveFocus) {
            const opener = this.el.ownerDocument.activeElement;
            window.requestAnimationFrame(() => this.focusPanel(opener));
        } else if (!this.state.open && (moveFocus || this.panel.contains(this.el.ownerDocument.activeElement))) {
            this.toggle.focus({ preventScroll: true });
        }
    }

    syncPanelState() {
        this.panel?.toggleAttribute('inert', !this.state.open);
        this.closeButton?.toggleAttribute('hidden', this.state.pinned);
    }

    focusPanel(opener) {
        const panel = this.panel;
        const document = this.el.ownerDocument;
        const focus = () => {
            if (panel === this.panel && this.state.open && !this.state.pinned && document.activeElement === opener) {
                panel.focus({ preventScroll: true });
            }
        };
        focus();
        if (document.activeElement !== opener) return;

        const animations = [];
        for (let part = panel; part && part !== this.el; part = part.parentElement) {
            animations.push(...(part.getAnimations?.() ?? []));
        }
        if (animations.length) Promise.allSettled(animations.map((animation) => animation.finished)).then(focus);
    }

    show() {
        if (!this.toggle || this.state.pinned || this.toggle.disabled || this.state.open) return;
        this.toggle.click();
    }

    close() {
        if (!this.toggle || this.state.pinned || !this.state.open) return;
        this.toggle.checked = false;
        this.toggle.dispatchEvent(new Event('change', { bubbles: true }));
    }

    destroy() {
        if (this.panel) this.panel.inert = false;
        if (this.closeButton) this.closeButton.hidden = true;
        this.state.open = false;
    }
}
