import { Component } from '../../component.js';

const clamp = (value, max) => Math.max(0, Math.min(value, max));
const scrollable = (overflow) => ['auto', 'scroll', 'overlay'].includes(overflow);
const edgeTolerance = 1;

export class ScrollArea extends Component {
    setup() {
        this.state = this.reactive({
            edges: { top: false, right: false, bottom: false, left: false },
            bounds: { left: '0px', top: '0px', width: '0px', height: '0px' },
        });
        this.viewport = null;
        this.observed = new Set();
        this.frame = null;
    }

    mount() {
        this.root = this.el.parentElement;
        this.window = this.el.ownerDocument.defaultView;
        if (!this.root || !this.window) return;

        this.resizeObserver = new ResizeObserver(() => this.schedule());
        this.viewportObserver = new MutationObserver(() => {
            this.observeSizes();
            this.schedule();
        });
        const rootObserver = new MutationObserver(() => this.connectViewport());
        rootObserver.observe(this.root, { childList: true, attributes: true, attributeFilter: ['class', 'style', 'dir', 'hidden'] });

        this.listen(this.root, 'scroll', (event) => {
            if (event.target === this.viewport) this.schedule();
        }, { capture: true, passive: true });
        this.listen(this.root, 'load', () => this.schedule(), true);
        const fonts = this.el.ownerDocument.fonts;
        if (fonts) this.listen(fonts, 'loadingdone', () => this.schedule());

        this.onCleanup(() => {
            rootObserver.disconnect();
            this.viewportObserver.disconnect();
            this.resizeObserver.disconnect();
            this.observed.clear();
            if (this.frame !== null) this.window.cancelAnimationFrame(this.frame);
            this.frame = null;
        });
        this.connectViewport();
    }

    mergeScope() {
        return {
            get edges() { return this.state.edges; },
            get bounds() { return this.state.bounds; },
            scroll: (edge) => this.scroll(edge),
        };
    }

    scroll(edge) {
        const viewport = this.viewport;
        if (!viewport || !Object.hasOwn(this.state.edges, edge) || !this.state.edges[edge]) return;

        const horizontal = edge === 'left' || edge === 'right';
        const step = (horizontal ? viewport.clientWidth : viewport.clientHeight) * 0.8;
        const distance = edge === 'left' || edge === 'top' ? -step : step;
        const reduceMotion = this.window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        viewport.scrollBy({
            left: horizontal ? distance : 0,
            top: horizontal ? 0 : distance,
            behavior: reduceMotion ? 'instant' : 'smooth',
        });
    }

    connectViewport() {
        const viewport = this.root.querySelector(':scope > [data-scroll-area-viewport]');
        if (viewport !== this.viewport) {
            this.viewportObserver.disconnect();
            this.viewport = viewport;
            if (viewport) this.viewportObserver.observe(viewport, {
                childList: true, subtree: true, characterData: true, attributes: true,
            });
            this.observeSizes();
        }
        this.schedule();
    }

    observeSizes() {
        const targets = new Set([this.root]);
        if (this.viewport) {
            targets.add(this.viewport);
            for (const child of this.viewport.children) targets.add(child);
        }
        for (const previous of this.observed) {
            if (!targets.has(previous)) this.resizeObserver.unobserve(previous);
        }
        for (const target of targets) {
            if (!this.observed.has(target)) this.resizeObserver.observe(target);
        }
        this.observed = targets;
    }

    schedule() {
        if (this.frame !== null) return;
        this.frame = this.window.requestAnimationFrame(() => {
            this.frame = null;
            this.measure();
        });
    }

    measure() {
        const viewport = this.viewport;
        const style = viewport ? this.window.getComputedStyle(viewport) : null;
        const width = viewport?.clientWidth ?? 0;
        const height = viewport?.clientHeight ?? 0;
        const maxX = width && height && scrollable(style?.overflowX) ? Math.max(0, viewport.scrollWidth - width) : 0;
        const maxY = width && height && scrollable(style?.overflowY) ? Math.max(0, viewport.scrollHeight - height) : 0;
        const x = clamp((viewport?.scrollLeft ?? 0) + (style?.direction === 'rtl' ? maxX : 0), maxX);
        const y = clamp(viewport?.scrollTop ?? 0, maxY);

        const edges = {
            top: y > edgeTolerance,
            right: maxX - x > edgeTolerance,
            bottom: maxY - y > edgeTolerance,
            left: x > edgeTolerance,
        };
        const focused = this.el.ownerDocument.activeElement?.closest('button[data-scroll-edge]');
        if (viewport && focused?.parentElement === this.el && !edges[focused.dataset.scrollEdge]) {
            viewport.focus({ preventScroll: true });
        }
        this.update('edges', edges);
        this.update('bounds', {
            left: (viewport ? viewport.offsetLeft + viewport.clientLeft : 0) + 'px',
            top: (viewport ? viewport.offsetTop + viewport.clientTop : 0) + 'px',
            width: width + 'px',
            height: height + 'px',
        });
    }

    update(part, values) {
        if (Object.keys(values).some(key => this.state[part][key] !== values[key])) {
            this.state[part] = values;
        }
    }
}
