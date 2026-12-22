import { Component } from '../../component.js';

const stacks = new WeakMap();

// Keep each panel in its original DOM subtree, including Alpine and Livewire state.
export class Panel extends Component {
    setup() {
        this.state = this.reactive({ collapsed: this.attrs.boolean('collapsed'), fullscreen: false, transitioning: false });
    }

    mergeScope() {
        return {
            get collapsed() { return this.collapsed; },
            get contentHidden() { return this.collapsed && !this.state.transitioning; },
            get fullscreen() { return this.state.fullscreen; },
            collapse: this.collapse,
            expand: this.expand,
            toggleCollapse: this.toggleCollapse,
            enterFullscreen: this.enterFullscreen,
            exitFullscreen: this.exitFullscreen,
            toggleFullscreen: this.toggleFullscreen,
        };
    }

    get collapsed() {
        return !this.state.fullscreen && this.state.collapsed;
    }

    collapse() {
        if (this.state.fullscreen || this.state.collapsed) return;
        this.setCollapsed(true);
    }

    expand() {
        if (this.state.fullscreen || !this.state.collapsed) return;
        this.setCollapsed(false);
    }

    canAnimate() {
        return this.el.animate && !this.el.ownerDocument.defaultView.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    setCollapsed(collapsed) {
        const sections = [...this.el.querySelectorAll(':scope > [data-panel-body], :scope > [data-panel-fold]')];
        const animate = sections.length && this.canAnimate();
        this.state.transitioning = !!animate;
        this.state.collapsed = collapsed;
        if (animate) {
            if (this.motion) {
                for (const animation of this.motion) animation.reverse();
            } else {
                // Alpine must reveal the sections before measuring their expanded heights.
                queueMicrotask(() => {
                    if (!this.motion && this.state.transitioning && this.state.collapsed === collapsed) {
                        this.animateSections(sections, collapsed);
                    }
                });
            }
        }
        this.change(collapsed ? 'collapse' : 'expand');
    }

    animateSections(sections, collapsed) {
        const height = this.el.getBoundingClientRect().height;
        const sizes = sections.map(section => section.getBoundingClientRect().height);
        const timing = { duration: 200, easing: 'ease-out', fill: 'both' };
        const frames = (open, closed) => collapsed ? [open, closed] : [closed, open];
        const remaining = height - sizes.reduce((sum, size) => sum + size, 0);
        const animations = [this.el.animate(frames(
            { height: height + 'px' }, { height: remaining + 'px' }
        ), timing)];
        sections.forEach((section, index) => {
            animations.push(section.animate(frames(
                { height: sizes[index] + 'px', overflow: 'hidden', flex: 'none' },
                { height: '0px', paddingBlock: '0px', borderBlockWidth: '0px', opacity: 0, overflow: 'hidden', flex: 'none' }
            ), timing));
        });
        this.motion = animations;
        animations[0].onfinish = () => this.stopMotion();
    }

    stopMotion() {
        this.state.transitioning = false;
        if (!this.motion) return;
        this.motion[0].onfinish = null;
        for (const animation of this.motion) animation.cancel();
        this.motion = null;
    }

    toggleCollapse() {
        this.collapsed ? this.expand() : this.collapse();
    }

    toggleFullscreen() {
        this.state.fullscreen ? this.exitFullscreen() : this.enterFullscreen();
    }

    enterFullscreen() {
        const el = this.el;
        const doc = el.ownerDocument;
        if (this.state.fullscreen || !el.isConnected) return;

        let stack = stacks.get(doc);
        if (!stack) {
            stack = [];
            stacks.set(doc, stack);
        }
        const parent = stack.at(-1);
        if (parent && (parent.restoring || !parent.el.contains(el))) return;

        // Finish a parent's entrance before measuring the nested panel.
        parent?.cancelFullscreenMotion();
        this.stopMotion();
        const rect = el.getBoundingClientRect();
        this.origin = rect.width && rect.height ? {
            top: rect.top + 'px',
            left: rect.left + 'px',
            width: rect.width + 'px',
            height: rect.height + 'px',
            borderRadius: doc.defaultView.getComputedStyle(el).borderRadius,
        } : null;
        this.pageScroll = { top: doc.defaultView.scrollY, left: doc.defaultView.scrollX };
        this.trigger = doc.activeElement;
        this.body = el.querySelector(':scope > [data-panel-body]');
        this.scroll = this.body?.scrollTop;
        if (el.showPopover) {
            el.setAttribute('popover', 'manual');
            el.showPopover();
        }

        // Only disable siblings that this layer owns. Earlier layers stay locked.
        this.siblings = [];
        for (let node = el; node && node !== (parent?.el ?? doc.body); node = node.parentElement) {
            for (const sibling of node.parentElement?.children ?? []) {
                if (sibling === node || sibling.hasAttribute('inert')) continue;
                sibling.setAttribute('inert', '');
                this.siblings.push(sibling);
            }
        }
        if (!parent) {
            this.overflow = doc.documentElement.style.overflow;
            doc.documentElement.style.overflow = 'hidden';
        }
        stack.push(this);
        this.state.fullscreen = true;
        doc.defaultView.addEventListener('keydown', this.escape);
        if (!el.contains(doc.activeElement)) el.focus({ preventScroll: true });
        this.animateFullscreen(false);
        this.change('enterFullscreen');
    }

    // Bubble after nested widgets have had a chance to consume Escape.
    escape = (event) => {
        if (event.key !== 'Escape' || event.defaultPrevented || event.repeat) return;
        if (stacks.get(this.el.ownerDocument)?.at(-1) !== this) return;
        event.preventDefault();
        this.exitFullscreen();
    };

    animateFullscreen(restoring) {
        // The empty frame tracks the CSS viewport size. Animate the box itself
        // so text and controls keep their proportions throughout the resize.
        if (!this.origin || !this.canAnimate()) return false;
        const frames = restoring ? [{}, this.origin] : [this.origin, {}];
        const animation = this.el.animate(frames, {
            duration: restoring ? 240 : 320,
            easing: restoring ? 'cubic-bezier(.4, 0, .2, 1)' : 'cubic-bezier(.2, .75, .25, 1)',
            fill: 'both',
        });
        this.fullscreenMotion = animation;
        animation.onfinish = () => {
            if (this.restoring) this.finishExit();
            else this.cancelFullscreenMotion();
        };
        return true;
    }

    cancelFullscreenMotion() {
        if (!this.fullscreenMotion) return;
        this.fullscreenMotion.onfinish = null;
        this.fullscreenMotion.cancel();
        this.fullscreenMotion = null;
    }

    exitFullscreen() {
        if (this.restoring || stacks.get(this.el.ownerDocument)?.at(-1) !== this) return;
        this.restoring = true;
        if (this.fullscreenMotion && this.canAnimate()) {
            this.fullscreenMotion.reverse();
        } else if (!this.animateFullscreen(true)) {
            this.finishExit();
        }
    }

    finishExit() {
        if (this.release()) this.change('exitFullscreen');
    }

    release() {
        const doc = this.el.ownerDocument;
        const stack = stacks.get(doc);
        if (stack?.at(-1) !== this) return false;
        this.cancelFullscreenMotion();
        this.restoring = false;
        stack.pop();
        doc.defaultView.removeEventListener('keydown', this.escape);
        this.state.fullscreen = false;
        if (this.el.showPopover) {
            if (this.el.isConnected) this.el.hidePopover();
            this.el.removeAttribute('popover');
        }
        for (const sibling of this.siblings) sibling.removeAttribute('inert');
        this.siblings = [];
        if (!stack.length) doc.documentElement.style.overflow = this.overflow;
        const target = this.trigger?.isConnected ? this.trigger : stack.at(-1)?.el;
        target?.focus({ preventScroll: true });
        const body = this.body;
        const scroll = this.scroll;
        const page = this.pageScroll;
        this.trigger = this.body = null;
        globalThis.Alpine.nextTick(() => {
            if (!this.el.isConnected || this.state.fullscreen) return;
            if (body?.isConnected) body.scrollTop = scroll;
            const view = doc.defaultView;
            if (!stack.length && (view.scrollY !== page.top || view.scrollX !== page.left)) {
                view.scrollTo({ ...page, behavior: 'instant' });
            }
        });
        return true;
    }

    change(action) {
        this.el.dispatchEvent(new CustomEvent('panelchange', {
            bubbles: true,
            composed: true,
            detail: { action, collapsed: this.collapsed, fullscreen: this.state.fullscreen },
        }));
    }

    destroy() {
        this.stopMotion();
        if (!this.state.fullscreen) return;
        const stack = stacks.get(this.el.ownerDocument);
        // Alpine can tear down the ancestor before its descendants.
        while (stack.at(-1) !== this) stack.at(-1).release();
        this.release();
    }
}
