import { Component } from '../../component.js';

const FALSE_ERROR_VALUES = new Set(['false', '0', 'null', 'off', 'no']);
const TRUE_ERROR_VALUES = new Set(['', 'true', '1']);

function resolveError(attributes) {
    if (!attributes?.has('error')) return { active: false, message: '' };

    const raw = attributes.get('error');
    if (raw === false || raw === null || raw === undefined) return { active: false, message: '' };

    const value = String(raw).trim();
    const normalized = value.toLowerCase();
    if (FALSE_ERROR_VALUES.has(normalized)) return { active: false, message: '' };
    if (TRUE_ERROR_VALUES.has(normalized)) return { active: true, message: '' };
    return { active: true, message: value };
}

const FIELD_TAGS = new Set(['input', 'textarea', 'select']);

/**
 * Headless text field. The wrapper owns the value, clear, and validity.
 * The consumer supplies an input, textarea, or select, plus any clear control and error text.
 */
export class Input extends Component {
    setup() {
        this.initialized = false;
        this.syncingHost = false;
        this.ownedValidityMessage = '';
        this.ownedAriaInvalid = false;
        this.missingFieldReported = false;
        const error = resolveError(this.attrs);
        this.state = this.reactive({
            value: '',
            invalid: error.active,
            errorMessage: error.message,
        });
    }

    mount() {
        this.listen(this.el, 'input', (event) => this.onFieldInput(event));
        queueMicrotask(() => queueMicrotask(() => this.initialize()));
    }

    mergeScope() {
        return {
            get value() { return this.state.value; },
            set value(value) { this.applyValue(value); },
            get invalid() { return this.state.invalid; },
            get errorMessage() { return this.state.errorMessage; },
            clear: this.clear,
            showError: this.showError,
        };
    }

    initialize() {
        if (this.initialized || !this.el.isConnected) return;
        this.initialized = true;
        const model = this.el._x_model;
        if (model) this.applyValue(model.get(), { dispatch: false });
        else if (this.field()) this.applyValue(this.field().value, { dispatch: false });
        this.syncError();
        this.startModelEffect();
    }

    startModelEffect() {
        const Alpine = globalThis.Alpine;
        if (!Alpine?.effect || !this.el._x_model) return;
        const runner = Alpine.effect(() => {
            const value = this.el._x_model?.get();
            if (this.syncingHost) return;
            this.applyValue(value, { dispatch: false });
        });
        this.onCleanup(() => Alpine.release?.(runner));
    }

    field() {
        if (FIELD_TAGS.has(this.el.localName)) return this.el;
        return this.el.querySelector('input, textarea, select');
    }

    requireField() {
        const field = this.field();
        if (field) return field;
        if (!this.missingFieldReported) {
            this.missingFieldReported = true;
            console.error("Component 'input' requires a descendant input, textarea, or select.");
        }
        return null;
    }

    onFieldInput(event) {
        const field = this.field();
        if (!this.initialized || this.syncingHost || !field || event.target !== field) return;
        this.state.value = field.value;
        this.commitModel();
    }

    applyValue(value, { dispatch = true } = {}) {
        const next = value == null ? '' : String(value);
        this.state.value = next;
        const field = this.field();
        if (field && field.value !== next) field.value = next;
        if (dispatch) this.commitModel();
    }

    commitModel() {
        this.syncingHost = true;
        try {
            this.el._x_model?.set(this.state.value);
        } finally {
            this.syncingHost = false;
        }
    }

    clear() {
        const field = this.requireField();
        if (!field || field.disabled || field.readOnly) return false;
        this.state.value = '';
        field.value = '';
        this.syncingHost = true;
        try {
            field.dispatchEvent(new Event('input', { bubbles: true }));
            field.dispatchEvent(new Event('change', { bubbles: true }));
            this.el._x_model?.set('');
        } finally {
            this.syncingHost = false;
        }
        return true;
    }

    showError() {
        const field = this.requireField();
        if (!field) return false;
        field.focus();
        return field.reportValidity();
    }

    syncError() {
        const error = resolveError(this.attrs);
        this.state.invalid = error.active;
        this.state.errorMessage = error.message;
        const field = this.field();
        if (!field) return;

        if (error.message) {
            field.setCustomValidity(error.message);
            this.ownedValidityMessage = error.message;
        } else {
            this.clearOwnedValidity(field);
        }

        if (error.active) {
            field.setAttribute('aria-invalid', 'true');
            this.ownedAriaInvalid = true;
        } else if (this.ownedAriaInvalid) {
            field.removeAttribute('aria-invalid');
            this.ownedAriaInvalid = false;
        }
    }

    clearOwnedValidity(field) {
        if (this.ownedValidityMessage && field.validationMessage === this.ownedValidityMessage) {
            field.setCustomValidity('');
        }
        this.ownedValidityMessage = '';
    }

    attributeChanged(name) {
        if (name === 'error' && this.initialized) this.syncError();
    }

    destroy() {
        const field = this.field();
        if (field) this.clearOwnedValidity(field);
    }
}
