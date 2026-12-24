import { Component } from '../../component.js';

export class Diff extends Component {
    setup() {
        this.state = this.reactive({ value: 50, position: 50 });
    }

    mount() {
        this.readControl();
        for (const type of ['input', 'change']) {
            this.listen(this.el, type, (event) => {
                if (event.target === this.control()) this.readControl();
            });
        }

        const observer = new MutationObserver(() => this.readControl());
        observer.observe(this.el, {
            subtree: true, childList: true, attributes: true, attributeFilter: ['min', 'max', 'step', 'value'],
        });
        this.onCleanup(() => observer.disconnect());
        this.listen(this.el.ownerDocument, 'reset', (event) => {
            if (this.control()?.form === event.target) queueMicrotask(() => this.readControl());
        }, true);
    }

    mergeScope() {
        return {
            get value() { return this.state.value; },
            get position() { return this.state.position; },
            setValue: (value) => this.setValue(value),
        };
    }

    control() {
        return this.el.querySelector('input[type="range"][data-diff-control]');
    }

    readControl() {
        const input = this.control();
        if (!input) return;

        const min = input.min === '' ? 0 : Number(input.min);
        const max = input.max === '' ? 100 : Number(input.max);
        this.state.value = input.valueAsNumber;
        this.state.position = max > min ? Math.max(0, Math.min(100, (this.state.value - min) / (max - min) * 100)) : 0;
    }

    setValue(value) {
        const input = this.control();
        if (!input || input.disabled) return;
        const previous = input.value;
        input.value = String(value);
        this.readControl();
        if (input.value === previous) return;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }
}
