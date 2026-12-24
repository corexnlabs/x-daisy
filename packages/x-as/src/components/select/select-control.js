import { Component } from '../../component.js';

/** Synchronizes an authored native select and its options with the owning select. */
export class SelectControl extends Component {
    static scoped = false;

    setup() {
        if (this.el.localName !== 'select') {
            throw new Error("Component 'select-control' requires a native <select> host.");
        }

        this.selectOwner = this.owner('select');
        if (!this.selectOwner) {
            throw new Error("Component 'select-control' requires an ancestor component 'select'.");
        }
        this.syncingOwner = false;
    }

    mount() {
        this.selectOwner.registerFormControl(this);
        this.listen(this.el, 'input', () => this.controlValueChanged());
        this.listen(this.el, 'change', () => this.controlValueChanged());
        this.listen(this.el, 'invalid', (event) => this.selectOwner?.formControlInvalid(event));
        const observer = new MutationObserver(() => this.syncFromOwner());
        observer.observe(this.el, {
            subtree: true,
            childList: true,
            characterData: true,
            attributes: true,
            attributeFilter: ['value', 'selected', 'disabled'],
        });
        this.onCleanup(() => observer.disconnect());
        queueMicrotask(() => this.syncFromOwner());
    }

    selectedValues() {
        return this.el.multiple
            ? [...this.el.selectedOptions].map((option) => option.value)
            : (this.el.selectedIndex === -1 ? [] : [this.el.value]);
    }

    controlValueChanged() {
        if (this.syncingOwner || !this.selectOwner) return;
        this.selectOwner.applyFormControlValues(this.selectedValues());
    }

    syncFromOwner() {
        if (!this.selectOwner || !this.el.isConnected) return;
        this.syncingOwner = true;
        try {
            const multiple = this.selectOwner.isMultiple();
            if (this.el.multiple !== multiple) {
                this.runtime.mutate((element) => { element.multiple = multiple; });
            }
            const values = this.selectOwner.selectedValues();
            if (multiple) {
                const selected = new Set(values);
                for (const option of this.el.options) {
                    const active = selected.has(option.value);
                    if (option.selected !== active) option.selected = active;
                }
            } else {
                const index = [...this.el.options].findIndex((option) => option.value === values[0]);
                if (this.el.selectedIndex !== index) this.el.selectedIndex = index;
            }
        } finally {
            this.syncingOwner = false;
        }
        this.selectOwner.formControlSynchronized();
    }

    attributeChanged(name) {
        if (name === 'multiple') this.syncFromOwner();
        else this.selectOwner?.formControlSynchronized();
    }

    destroy() {
        this.selectOwner?.unregisterFormControl(this);
        this.selectOwner = null;
    }
}
