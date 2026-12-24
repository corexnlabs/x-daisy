import { Component } from '../../component.js';

function normalizeText(value) {
    return String(value ?? '').replace(/\s+/g, ' ').trim();
}

export class Option extends Component {
    setup() {
        this.selectOwner = null;
        this.ownerErrorReported = false;
        this.metadata = this.readMetadata();
        this.state = this.reactive({
            value: this.metadata.value,
            label: this.metadata.label,
            selection: this.metadata.selection,
            selectionCustom: this.metadata.selectionCustom,
            description: this.metadata.description,
            keywords: this.metadata.keywords,
            disabled: this.metadata.disabled,
            attached: false,
        });
    }

    mount() {
        this.connectOwner();
        this.observeText();
        queueMicrotask(() => {
            if (!this.el.isConnected || this.selectOwner || this.ownerErrorReported) return;
            this.ownerErrorReported = true;
            console.error("Component 'option' requires an ancestor component 'select'.");
        });
    }

    mergeScope() {
        return {
            get value() { return this.state.value; },
            get label() { return this.state.label; },
            get selection() { return this.state.selection; },
            get selectionCustom() { return this.state.selectionCustom; },
            get description() { return this.state.description; },
            get keywords() { return this.state.keywords; },
            get selected() { return this.isSelected(); },
            set selected(value) {
                if (value) this.select();
                else this.unselect();
            },
            get disabled() { return this.isDisabled(); },
            set disabled(value) {
                if (value) this.disable();
                else this.enable();
            },
            get attached() { return this.state.attached; },
            get matchesQuery() { return this.matches(); },
            select: this.select,
            unselect: this.unselect,
            toggle: this.toggle,
            enable: this.enable,
            disable: this.disable,
            matches: this.matches,
        };
    }

    readMetadata() {
        return {
            value: this.resolveValue(),
            label: this.resolveLabel(),
            selection: this.resolveSelection(),
            selectionCustom: this.hasCustomSelection(),
            description: this.resolveDescription(),
            keywords: this.resolveKeywords(),
            disabled: this.el.hasAttribute('disabled'),
            selected: this.hasSelectedAttribute(),
        };
    }

    syncMetadata() {
        this.metadata = this.readMetadata();
        if (!this.state) return;
        this.state.value = this.metadata.value;
        this.state.label = this.metadata.label;
        this.state.selection = this.metadata.selection;
        this.state.selectionCustom = this.metadata.selectionCustom;
        this.state.description = this.metadata.description;
        this.state.keywords = this.metadata.keywords;
        this.state.disabled = this.metadata.disabled;
    }

    resolveValue() {
        const value = this.attrs.get('data-x-option-value') ?? this.attrs.get('value');
        if (value !== null) return value;
        const label = this.explicitLabel();
        if (label !== null) return label;
        return this.textContent();
    }

    optionValue() {
        return this.state?.value ?? this.resolveValue();
    }

    explicitLabel() {
        if (!this.attrs.has('label')) return null;
        return String(this.attrs.get('label') ?? '').trim();
    }

    textContent() {
        if (!this.el.querySelector('[data-x-option-selection], [data-x-option-affix]')) {
            return normalizeText(this.el.textContent);
        }

        const clone = this.el.cloneNode(true);
        clone.querySelectorAll('[data-x-option-selection], [data-x-option-affix]').forEach((node) => {
            node.remove();
        });
        return normalizeText(clone.textContent);
    }

    resolveLabel() {
        const explicit = this.explicitLabel();
        if (explicit) return explicit;
        const text = this.textContent();
        if (text) return text;
        return this.resolveValue();
    }

    labelText() {
        return this.state?.label ?? this.resolveLabel();
    }

    resolveDescription() {
        if (this.attrs.has('description')) return String(this.attrs.get('description') ?? '').trim();
        return normalizeText(this.el.querySelector('[data-x-option-description]')?.textContent ?? '');
    }

    descriptionText() {
        return this.state?.description ?? this.resolveDescription();
    }

    resolveKeywords() {
        return String(this.attrs.get('keywords') ?? '').trim();
    }

    keywordsText() {
        return this.state?.keywords ?? this.resolveKeywords();
    }

    selectionMarkup() {
        const template = this.el.querySelector('[data-x-option-selection]');
        if (!template) return null;
        const markup = template.innerHTML.trim();
        return markup === '' ? null : markup;
    }

    resolveSelection() {
        const markup = this.selectionMarkup();
        if (markup !== null) return markup;
        if (this.attrs.has('selection')) return String(this.attrs.get('selection') ?? '');
        return this.resolveLabel() || this.resolveValue();
    }

    selectionText() {
        return this.state?.selection ?? this.resolveSelection();
    }

    hasCustomSelection() {
        return this.selectionMarkup() !== null || this.attrs.has('selection');
    }

    hasSelectedAttribute() {
        if (this.el.localName === 'option') return this.el.selected || this.el.hasAttribute('selected');
        return this.el.hasAttribute('selected');
    }

    isDisabled() {
        return this.state?.disabled ?? this.el.hasAttribute('disabled');
    }

    isSelected() {
        return this.selectOwner?.store?.isOptionSelected(this) ?? false;
    }

    ownerSelect() {
        return this.selectOwner;
    }

    connectOwner() {
        const next = this.owner('select');
        if (next === this.selectOwner) return Boolean(next);
        this.selectOwner?.unregisterOption(this);
        this.selectOwner = next;
        this.ownerErrorReported = false;
        if (!next) {
            this._setStoreActive(false);
            return false;
        }
        next.registerOption(this);
        return true;
    }

    select() {
        return this.selectOwner?.store?.selectOption(this) ?? false;
    }

    unselect() {
        return this.selectOwner?.store?.unselectOption(this) ?? false;
    }

    toggle() {
        return this.selectOwner?.store?.toggleOption(this) ?? false;
    }

    enable() {
        if (!this.el.hasAttribute('disabled')) return false;
        const previous = this.metadata;
        this.runtime.mutate((element) => element.removeAttribute('disabled'));
        this.syncMetadata();
        this.selectOwner?.optionChanged(this, 'disabled', previous);
        return true;
    }

    disable() {
        if (this.el.hasAttribute('disabled')) return false;
        const previous = this.metadata;
        this.runtime.mutate((element) => element.setAttribute('disabled', ''));
        this.syncMetadata();
        this.selectOwner?.optionChanged(this, 'disabled', previous);
        return true;
    }

    matches(query = this.selectOwner?.query() ?? '') {
        const needle = String(query ?? '').trim().toLocaleLowerCase();
        if (!needle) return true;
        return [this.labelText(), this.optionValue(), this.descriptionText(), this.keywordsText()]
            .some((value) => String(value ?? '').toLocaleLowerCase().includes(needle));
    }

    _setStoreActive(active) {
        if (this.state) this.state.attached = Boolean(active);
    }

    _syncSelectedAttribute(selected) {
        const active = Boolean(selected);
        if (this.el.localName === 'option' && this.selectOwner?.el?.localName === 'select') {
            if (this.el.selected === active) return;
            this.runtime.mutate(() => {
                this.el.selected = active;
            });
            return;
        }
        if (this.el.hasAttribute('selected') === active) return;
        this.runtime.mutate((element) => element.toggleAttribute('selected', active));
    }

    attributeChanged(name) {
        if (name === 'data-x-option-value') name = 'value';
        if (![
            'value',
            'label',
            'selected',
            'disabled',
            'description',
            'keywords',
            'selection',
        ].includes(name)) return;
        this.publishChange(name);
    }

    observeText() {
        if (typeof MutationObserver === 'undefined') return;
        const observer = new MutationObserver(() => this.publishChange('source'));
        observer.observe(this.el, { childList: true, characterData: true, subtree: true });
        this.onCleanup(() => observer.disconnect());
    }

    publishChange(name) {
        const previous = this.metadata;
        this.syncMetadata();
        this.connectOwner();
        this.selectOwner?.optionChanged(this, name, previous);
    }

    destroy() {
        this.selectOwner?.unregisterOption(this);
        this.selectOwner = null;
        if (this.state) this.state.attached = false;
    }
}
