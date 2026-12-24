import { Input } from './input.js';
import { publishValue, watchHostModel } from '../../support/model.js';

function tagList(value) {
    if (!Array.isArray(value)) return [];
    return [...new Set(value.filter((tag) => typeof tag === 'string').map((tag) => tag.trim()).filter(Boolean))];
}

/** Free-text entry. The consumer authors chips and submission controls from tags. */
export class TagsInput extends Input {
    setup() {
        super.setup();
        const initial = JSON.parse(this.attrs.get('data-tags-value') ?? '[]');
        this.tags = this.reactive({ values: tagList(initial), draft: '', limit: null });
        this.defaults = this.tags.values.slice();
        this.readLimit();
    }

    initialize() {
        if (this.el._x_model) this.defaults = tagList(this.el._x_model.get());
        super.initialize();
    }

    mount() {
        super.mount();
        this.listen(this.el, 'keydown', (event) => this.onKeydown(event));
        this.listen(this.el, 'paste', (event) => this.onPaste(event));
        this.listen(this.el, 'focusout', (event) => {
            if (!this.el.contains(event.relatedTarget)) this.add();
        });
        this.listen(this.el, 'compositionstart', (event) => {
            if (event.target === this.control) this.composing = true;
        });
        this.listen(this.el, 'compositionend', (event) => {
            if (event.target === this.control) this.composing = false;
        });
    }

    mergeScope() {
        return Object.defineProperties(super.mergeScope(), Object.getOwnPropertyDescriptors({
            get value() { return this.tags.values.slice(); },
            set value(value) { this.setTags(value, true); },
            get hasValue() { return this.tags.values.length > 0; },
            get disabled() { return this.tags.disabled; },
            get atMax() { return this.tags.limit !== null && this.tags.values.length >= this.tags.limit; },
            add: this.add,
            remove: this.remove,
        }));
    }

    usesOwnModel() {
        return true;
    }

    startModelEffect() {
        watchHostModel(this, (value) => this.setTags(value));
    }

    connectControl() {
        super.connectControl();
        if (this.control && this.control.value !== this.tags.draft) this.control.value = this.tags.draft;
    }

    applyValue(value) {
        if (Array.isArray(value)) this.setTags(value);
        else if (this.el._x_model && value == null) this.setTags([]);
    }

    onFieldInput(event) {
        if (event.target === this.control) this.tags.draft = this.control.value;
    }

    modelValue() {
        return this.tags.values.slice();
    }

    resetValue() {
        this.setDraft('');
        this.setTags(this.defaults);
        this.syncError();
    }

    syncValidation() {
        super.syncValidation();
        this.tags.disabled = Boolean(this.control?.matches(':disabled'));
    }

    syncCustomValidity(message) {
        const required = this.attrs.get('data-tags-required');
        super.syncCustomValidity(message || (required && !this.tags.values.length ? required : ''));
    }

    readLimit() {
        const max = this.attrs.get('data-tags-max');
        this.tags.limit = max !== null && /^\d+$/.test(max) ? Number(max) : null;
    }

    attributeChanged(name) {
        super.attributeChanged(name);
        if (name === 'data-tags-max') this.readLimit();
        if (name === 'data-tags-required') this.syncError();
        if (name === 'data-tags-value' && !this.el._x_model) {
            this.setTags(JSON.parse(this.attrs.get(name) ?? '[]'));
        }
    }

    setDraft(value) {
        this.tags.draft = value;
        if (this.control) this.control.value = value;
    }

    setTags(values, publish = false) {
        const next = tagList(values);
        if (next.length === this.tags.values.length && next.every((tag, index) => tag === this.tags.values[index])) return false;
        this.tags.values = next;
        this.syncError();
        if (publish) publishValue(this.el, next.slice());
        return true;
    }

    add(text = this.control?.value ?? '') {
        if (!this.state.writable || this.composing) return false;
        const pending = tagList(text.split(/[,\r\n]+/)).filter((tag) => !this.tags.values.includes(tag));
        const room = this.tags.limit === null ? pending.length : Math.max(0, this.tags.limit - this.tags.values.length);
        this.setDraft(pending.slice(room).join(', '));
        return this.setTags([...this.tags.values, ...pending.slice(0, room)], true);
    }

    remove(tag, focus = false) {
        if (!this.state.writable) return false;
        const removed = this.setTags(this.tags.values.filter((value) => value !== tag), true);
        if (removed && focus) this.control?.focus();
        return removed;
    }

    clear({ focus = false } = {}) {
        if (!this.state.writable) return false;
        this.setDraft('');
        const cleared = this.setTags([], true);
        if (focus) this.control?.focus();
        return cleared;
    }

    onKeydown(event) {
        if (event.target !== this.control || event.isComposing || this.composing || event.keyCode === 229) return;
        if (event.key === ',' || (event.key === 'Enter' && this.control.value.trim())) {
            event.preventDefault();
            this.add();
        } else if (event.key === 'Backspace' && this.control.value === '' && this.tags.values.length) {
            event.preventDefault();
            this.remove(this.tags.values.at(-1));
        }
    }

    onPaste(event) {
        if (event.target !== this.control || !this.state.writable || this.composing) return;
        const text = event.clipboardData?.getData('text/plain') ?? '';
        if (!/[,\r\n]/.test(text)) return;
        event.preventDefault();
        const { value, selectionStart, selectionEnd } = this.control;
        this.add(value.slice(0, selectionStart) + text + value.slice(selectionEnd));
    }
}
