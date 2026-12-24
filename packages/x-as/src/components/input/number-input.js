import { Input } from './input.js';

/** A stepper for one author-supplied native number input. */
export class NumberInput extends Input {
    static defaultNamespace = '$input';

    setup() {
        super.setup();
        this.stepState = this.reactive({ up: false, down: false });
    }

    mergeScope() {
        return Object.defineProperties(super.mergeScope(), Object.getOwnPropertyDescriptors({
            get value() { return this.modelValue(); },
            set value(value) { this.applyValue(value); },
            get canIncrement() { return this.stepState.up; },
            get canDecrement() { return this.stepState.down; },
            increment() { return this.step('up'); },
            decrement() { return this.step('down'); },
        }));
    }

    modelValue() {
        const value = Number(this.state.value);
        return this.state.value !== '' && Number.isFinite(value) ? value : null;
    }

    writeValue(field, value) {
        super.writeValue(field, value);
        return field?.value ?? '';
    }

    usesOwnModel() {
        return true;
    }

    onFieldInput(event) {
        if (event.target === this.control && this.control.validity.badInput) {
            this.syncValidation();
            return;
        }
        super.onFieldInput(event);
    }

    syncValidation() {
        super.syncValidation();
        const field = this.control;
        const writable = this.state.writable && field?.type === 'number' && field.step !== 'any';
        const value = field?.valueAsNumber;
        const hasValue = Number.isFinite(value);
        this.stepState.up = Boolean(writable && (!hasValue || field.max === '' || value < Number(field.max)));
        this.stepState.down = Boolean(writable && (!hasValue || field.min === '' || value > Number(field.min)));
    }

    step(direction) {
        this.syncValidation();
        if (!this.stepState[direction]) return false;
        const field = this.control;
        const previous = field.value;
        if (direction === 'up') field.stepUp();
        else field.stepDown();
        if (field.value === previous) return false;
        field.dispatchEvent(new Event('input', { bubbles: true }));
        field.dispatchEvent(new Event('change', { bubbles: true }));
        return true;
    }
}
