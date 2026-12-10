import { Component } from '../../component.js';

const FALSE_ERROR_VALUES = new Set(['false', '0', 'null', 'off', 'no']);
const TRUE_ERROR_VALUES = new Set(['', 'true', '1']);
const FIELD_SELECTOR = 'input, textarea, select';
const FIELD_ATTRIBUTES = [
    'id', 'for', 'aria-invalid', 'aria-describedby', 'disabled', 'readonly', 'required',
    'multiple', 'min', 'max', 'step', 'minlength', 'maxlength', 'pattern', 'type', 'value',
    'data-input-initial-error', 'data-input-initial-invalid',
];

function resolveError(attributes) {
    if (!attributes.has('error')) return { active: false, message: '' };

    const value = String(attributes.get('error')).trim();
    const normalized = value.toLowerCase();
    if (FALSE_ERROR_VALUES.has(normalized)) return { active: false, message: '' };
    if (TRUE_ERROR_VALUES.has(normalized)) return { active: true, message: '' };
    return { active: true, message: value };
}

function tokens(attribute) {
    return new Set(attribute?.trim().split(/\s+/).filter(Boolean));
}

/** The consumer authors the control, label, and supporting content. */
export class Input extends Component {
    setup() {
        this.initialized = false;
        this.resetting = false;
        this.syncingHost = false;
        this.missingFieldReported = false;
        this.checkedInvalid = false;
        this.control = null;
        this.ownedValidityMessage = '';
        this.previousAriaInvalid = undefined;
        this.addedDescriptions = new Set();
        this.addedId = null;

        const error = resolveError(this.attrs);
        this.state = this.reactive({
            value: '',
            invalid: error.active,
            errorMessage: error.message,
            errorVisible: error.active,
            validationMessage: error.message,
            reportable: false,
            writable: false,
        });
    }

    mount() {
        this.listen(this.el, 'input', (event) => this.onFieldInput(event));
        this.listen(this.el, 'change', (event) => {
            if (event.target === this.control) this.syncValidation();
        });
        this.listen(this.el, 'invalid', (event) => {
            if (event.target !== this.control) return;
            this.checkedInvalid = true;
            this.syncValidation();
        }, true);
        this.listen(this.el.ownerDocument, 'reset', (event) => {
            const field = this.control;
            if (field?.form !== event.target || this.resetting) return;
            this.resetting = true;
            queueMicrotask(() => {
                this.resetting = false;
                if (field !== this.control) return;
                if (event.defaultPrevented) {
                    const model = this.el._x_model;
                    if (model) this.applyValue(model.get(), { dispatch: false });
                    return;
                }
                this.checkedInvalid = false;
                this.state.value = field.value;
                this.commitModel();
                this.syncValidation();
            });
        }, true);

        queueMicrotask(() => queueMicrotask(() => this.initialize()));
    }

    mergeScope() {
        return {
            get value() { return this.state.value; },
            set value(value) { this.applyValue(value); },
            get invalid() { return this.state.invalid; },
            get errorMessage() { return this.state.errorMessage; },
            get errorVisible() { return this.state.errorVisible; },
            get validationMessage() { return this.state.validationMessage; },
            get reportable() { return this.state.reportable; },
            get writable() { return this.state.writable; },
            clear: this.clear,
            showError: this.showError,
            checkValidity: this.checkValidity,
            reportValidity: this.reportValidity,
        };
    }

    initialize() {
        if (this.initialized || this.host.destroyed || !this.el.isConnected) return;
        this.initialized = true;
        this.connectControl();
        this.startModelEffect();

        const observer = new MutationObserver(() => this.connectControl());
        observer.observe(this.el, {
            subtree: true, childList: true, attributes: true, attributeFilter: FIELD_ATTRIBUTES,
        });
        this.onCleanup(() => observer.disconnect());
    }

    startModelEffect() {
        const Alpine = globalThis.Alpine;
        if (!Alpine?.effect || !this.el._x_model) return;
        const runner = Alpine.effect(() => {
            const value = this.el._x_model?.get();
            if (!this.syncingHost && !this.resetting) this.applyValue(value, { dispatch: false });
        });
        this.onCleanup(() => Alpine.release?.(runner));
    }

    field() {
        if (this.el.matches(FIELD_SELECTOR)) return this.el;
        const shell = this.el.querySelector(':scope > [data-input-shell]');
        if (!shell) return this.el.querySelector(FIELD_SELECTOR);

        return shell.querySelector('[data-input-control]')
            ?? [...shell.querySelectorAll('input:not([type="hidden"])')]
                .find((input) => !input.closest('[data-input-accessory]'))
            ?? null;
    }

    connectControl() {
        const field = this.field();
        const changed = field !== this.control;
        if (changed) {
            this.releaseControl();
            this.control = field;
            this.checkedInvalid = false;
        }
        if (field) {
            this.adoptRenderedFeedback();
            if (changed) {
                const model = this.el._x_model;
                this.applyValue(model ? model.get() : field.value, { dispatch: false });
            }
        }
        this.syncError();
    }

    adoptRenderedFeedback() {
        const field = this.control;
        if (field.hasAttribute('data-input-initial-invalid')) {
            if (this.previousAriaInvalid === undefined && field.getAttribute('aria-invalid') === 'true') {
                this.previousAriaInvalid = null;
            }
            field.removeAttribute('data-input-initial-invalid');
        }
        const description = field.getAttribute('data-input-initial-error');
        if (description) {
            this.addedDescriptions.add(description);
            field.removeAttribute('data-input-initial-error');
        }
    }

    requireField() {
        if (this.control) return this.control;
        const field = this.field();
        if (field) return field;
        if (!this.missingFieldReported) {
            this.missingFieldReported = true;
            console.error("Component 'input' requires a descendant input, textarea, or select.");
        }
        return null;
    }

    onFieldInput(event) {
        const field = this.control;
        if (!field || this.syncingHost || event.target !== field) return;
        this.state.value = field.value;
        this.commitModel();
        this.syncValidation();
    }

    applyValue(value, { dispatch = true } = {}) {
        const next = value == null ? '' : String(value);
        this.state.value = next;
        const field = this.control ?? this.field();
        if (field && field.value !== next) field.value = next;
        if (dispatch) this.commitModel();
        this.syncValidation();
    }

    commitModel() {
        this.syncingHost = true;
        try {
            this.el._x_model?.set(this.state.value);
        } finally {
            this.syncingHost = false;
        }
    }

    clear(options) {
        const field = this.requireField();
        if (!field || field.matches(':disabled') || field.readOnly) return false;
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
        this.syncValidation();
        if (options?.focus) field.focus();
        return true;
    }

    showError() {
        return this.reportValidity();
    }

    checkValidity() {
        return this.requireField()?.checkValidity() ?? false;
    }

    reportValidity() {
        const field = this.requireField();
        if (!field) return false;
        if (field.willValidate) field.focus();
        return field.reportValidity();
    }

    syncError() {
        const error = resolveError(this.attrs);
        this.state.invalid = error.active;
        this.state.errorMessage = error.message;
        this.syncCustomValidity(error.message);
        this.syncValidation();
    }

    syncCustomValidity(message) {
        const field = this.control;
        if (!field?.willValidate) return;

        if (this.ownedValidityMessage && field.validationMessage !== this.ownedValidityMessage) {
            this.ownedValidityMessage = '';
        }
        if (field.validity.customError && !this.ownedValidityMessage) return;
        if (message === this.ownedValidityMessage) return;

        field.setCustomValidity(message);
        this.ownedValidityMessage = message;
    }

    syncValidation() {
        const field = this.control;
        const reportable = Boolean(field?.willValidate && !field.validity.valid);
        if (!reportable) this.checkedInvalid = false;
        this.state.reportable = reportable;
        this.state.writable = Boolean(field && !field.matches(':disabled') && !field.readOnly);
        this.state.errorVisible = this.state.invalid || this.checkedInvalid;
        this.state.validationMessage = this.state.errorMessage
            || (this.state.errorVisible && reportable ? field.validationMessage : '');

        if (!field) return;
        this.syncAriaInvalid(this.state.invalid
            || (this.el.hasAttribute('data-input-feedback') && this.checkedInvalid));
        this.syncAssociations();
    }

    syncAriaInvalid(active) {
        const field = this.control;
        const current = field.getAttribute('aria-invalid');
        if (current !== 'true') this.previousAriaInvalid = undefined;

        if (active && current !== 'true') {
            this.previousAriaInvalid = current;
            field.setAttribute('aria-invalid', 'true');
        } else if (!active && this.previousAriaInvalid !== undefined) {
            if (this.previousAriaInvalid === null) field.removeAttribute('aria-invalid');
            else field.setAttribute('aria-invalid', this.previousAriaInvalid);
            this.previousAriaInvalid = undefined;
        }
    }

    syncAssociations() {
        const field = this.control;
        if (!this.el.hasAttribute('data-input-feedback')) return;

        const label = this.el.querySelector('[data-input-label]');
        if (label) {
            if (!field.id && label.htmlFor) {
                field.id = label.htmlFor;
                this.addedId = field.id;
            }
            if (field.id && label.htmlFor !== field.id) label.htmlFor = field.id;
        }

        const descriptions = [...this.el.querySelectorAll('[data-input-description]')].map((element) => element.id);
        const error = this.el.querySelector('[data-input-error-message]');
        if (this.state.errorVisible && error) descriptions.push(error.id);
        this.syncDescriptions(descriptions.filter(Boolean));
    }

    syncDescriptions(descriptions) {
        const field = this.control;
        const original = field.getAttribute('aria-describedby');
        const references = tokens(original);
        for (const id of this.addedDescriptions) {
            if (!descriptions.includes(id)) {
                references.delete(id);
                this.addedDescriptions.delete(id);
            }
        }
        for (const id of descriptions) {
            if (!references.has(id)) {
                references.add(id);
                this.addedDescriptions.add(id);
            }
        }
        const next = [...references].join(' ');
        if (next && next !== original) field.setAttribute('aria-describedby', next);
        else if (!next && original !== null) field.removeAttribute('aria-describedby');
    }

    releaseControl() {
        const field = this.control;
        if (!field) return;
        this.syncAriaInvalid(false);
        if (this.addedDescriptions.size) this.syncDescriptions([]);
        if (this.addedId && field.id === this.addedId) field.removeAttribute('id');
        if (this.ownedValidityMessage && field.validationMessage === this.ownedValidityMessage) {
            field.setCustomValidity('');
        }
        this.addedId = null;
        this.ownedValidityMessage = '';
        this.control = null;
    }

    attributeChanged(name) {
        if (name === 'error' && this.initialized) this.syncError();
    }

    destroy() {
        this.releaseControl();
    }
}
