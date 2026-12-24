import { Component } from '../../component.js';
import { watchHostModel } from '../../support/model.js';

let nextPanelId = 0;

function finite(value, fallback) {
    const number = typeof value === 'number' || (typeof value === 'string' && value.trim()) ? Number(value) : NaN;
    return Number.isFinite(number) ? number : fallback;
}

function clamp(value, min, max) {
    return Math.max(min, Math.min(max, value));
}

/** The consumer authors two panels and one focusable separator. */
export class Resizable extends Component {
    setup() {
        this.state = this.reactive({
            min: 10, max: 90, step: 2, orientation: 'vertical', primaryId: null,
            value: 50, position: 50, dragging: false, disabled: false,
        });
        this.readOptions();
        this.apply(this.defaultValue());
    }

    mount() {
        this.refreshPanels();
        const observer = new MutationObserver(() => this.refreshPanels());
        observer.observe(this.el, { childList: true });
        this.onCleanup(() => observer.disconnect());
        this.listen(this.el, 'pointerdown', (event) => this.start(event));
        this.listen(this.el, 'pointermove', (event) => this.move(event));
        this.listen(this.el, 'pointerup', (event) => {
            if (event.pointerId === this.drag?.id) {
                const position = this.state.position;
                this.stop();
                this.commit(position, true);
            }
        });
        for (const type of ['pointercancel', 'lostpointercapture']) {
            this.listen(this.el, type, (event) => {
                if (event.target === this.drag?.handle && event.pointerId === this.drag?.id) this.stop();
            });
        }
        this.listen(this.el, 'keydown', (event) => this.onKeydown(event));

        queueMicrotask(() => queueMicrotask(() => {
            if (this.host.destroyed || !this.el._x_model) return;
            this.apply(this.el._x_model.get());
            watchHostModel(this, (value) => {
                const next = this.normalize(value);
                if (next === this.state.value) return;
                this.stop();
                this.apply(next);
            });
        }));
    }

    mergeScope() {
        return {
            get value() { return this.state.value; },
            set value(value) {
                this.stop();
                this.commit(value);
            },
            get position() { return this.state.position; },
            get dragging() { return this.state.dragging; },
            get orientation() { return this.state.orientation; },
            get primaryId() { return this.state.primaryId; },
            get min() { return this.state.min; },
            get max() { return this.state.max; },
            get disabled() { return this.state.disabled || !this.state.primaryId || this.state.min === this.state.max; },
        };
    }

    readOptions() {
        this.state.min = clamp(finite(this.attrs.get('data-resizable-min'), 10), 0, 100);
        this.state.max = clamp(finite(this.attrs.get('data-resizable-max'), 90), this.state.min, 100);
        this.state.step = Math.max(0.01, finite(this.attrs.get('data-resizable-step'), 2));
        this.state.orientation = this.attrs.get('data-direction') === 'vertical' ? 'horizontal' : 'vertical';
        this.state.disabled = this.attrs.boolean('disabled');
    }

    defaultValue() {
        return finite(this.attrs.get('data-resizable-value'), 50);
    }

    normalize(value) {
        const result = Math.round(finite(value, this.defaultValue()) * 100) / 100;
        return clamp(result, this.state.min, this.state.max);
    }

    apply(value) {
        this.state.value = this.normalize(value);
        this.state.position = this.state.value;
    }

    commit(value, user = false) {
        const previous = this.state.value;
        this.apply(value);
        if (previous === this.state.value) return;
        this.el._x_model?.set(this.state.value);
        if (user) {
            this.el.dispatchEvent(new CustomEvent('resize-end', {
                bubbles: true,
                detail: { value: this.state.value },
            }));
        }
    }

    refreshPanels() {
        const parts = [...this.el.children].filter((child) =>
            child.hasAttribute('data-resizable-panel') || child.hasAttribute('data-resizable-handle'));
        const [primary, handle, secondary] = parts;
        const valid = parts.length === 3 && primary.hasAttribute('data-resizable-panel') && handle.hasAttribute('data-resizable-handle')
            && secondary?.hasAttribute('data-resizable-panel');
        if (this.drag && this.drag.handle !== handle) this.stop();
        this.handle = valid ? handle : null;
        if (valid && !primary.id) primary.id = 'resizable-panel-' + ++nextPanelId;
        this.state.primaryId = valid ? primary.id : null;
    }

    isHandleEvent(event) {
        return Boolean(this.handle?.contains(event.target) && !this.state.disabled && this.state.min !== this.state.max);
    }

    horizontal() {
        return this.state.orientation === 'vertical';
    }

    rtl() {
        return this.horizontal() && getComputedStyle(this.el).direction === 'rtl';
    }

    start(event) {
        if (!this.isHandleEvent(event) || this.drag || event.button !== 0 || event.isPrimary === false) return;
        const axis = this.horizontal() ? 'width' : 'height';
        const space = this.el.getBoundingClientRect()[axis] - this.handle.getBoundingClientRect()[axis];
        if (space <= 0) return;
        event.preventDefault();
        this.handle.focus({ preventScroll: true });
        this.handle.setPointerCapture?.(event.pointerId);
        this.drag = {
            handle: this.handle, id: event.pointerId, space, initial: this.state.position,
            origin: this.horizontal() ? event.clientX : event.clientY,
            sign: this.rtl() ? -1 : 1,
        };
        this.state.dragging = true;
    }

    move(event) {
        const drag = this.drag;
        if (!drag || drag.id !== event.pointerId) return;
        const coordinate = this.horizontal() ? event.clientX : event.clientY;
        this.state.position = this.normalize(drag.initial + (coordinate - drag.origin) * drag.sign / drag.space * 100);
    }

    stop() {
        const drag = this.drag;
        if (!drag) return;
        this.drag = null;
        this.state.dragging = false;
        this.state.position = this.state.value;
        if (drag.handle.hasPointerCapture?.(drag.id)) drag.handle.releasePointerCapture(drag.id);
    }

    onKeydown(event) {
        if (!this.isHandleEvent(event) || this.drag || event.altKey || event.ctrlKey || event.metaKey) return;
        const keys = this.horizontal()
            ? { ArrowLeft: this.rtl() ? 1 : -1, ArrowRight: this.rtl() ? -1 : 1 }
            : { ArrowUp: -1, ArrowDown: 1 };
        let next;
        if (event.key === 'Home') next = this.state.min;
        else if (event.key === 'End') next = this.state.max;
        else if (Object.hasOwn(keys, event.key)) next = this.state.value + keys[event.key] * this.state.step;
        else return;

        event.preventDefault();
        this.commit(next, true);
    }

    attributeChanged(name) {
        if (['data-direction', 'data-resizable-min', 'data-resizable-max', 'data-resizable-step', 'disabled'].includes(name)) {
            this.stop();
            this.readOptions();
            this.apply(this.state.value);
        } else if (name === 'data-resizable-value' && !this.el._x_model) {
            this.stop();
            this.apply(this.defaultValue());
        }
    }

    destroy() {
        this.stop();
    }
}
