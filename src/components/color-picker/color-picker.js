import { Component } from '../../component.js';
import { Host } from '../../host.js';
import { publishValue, watchHostModel } from '../../support/model.js';
import { DEFAULT_COLOR, hexToHsl, hslToHex, normalizeHex } from './color-value.js';

const CHANNEL_LIMITS = { hue: 360, saturation: 100, lightness: 100 };

/** Color, drafts, and form synchronization for author-supplied controls. */
export class ColorPicker extends Component {
    setup() {
        this.initial = normalizeHex(this.attrs.get('data-color-value')) ?? DEFAULT_COLOR;
        this.editorEvents = new Map();
        this.validityControl = null;
        this.ownedValidity = '';
        this.state = this.reactive({
            value: this.initial,
            draft: this.initial,
            hex: this.initial,
            channels: hexToHsl(this.initial),
            open: false,
            disabled: this.attrs.boolean('disabled'),
            readonly: this.attrs.boolean('readonly'),
            inline: this.attrs.boolean('data-color-inline'),
        });
    }

    mount() {
        this.listen(this.el, 'keydown', (event) => {
            if (event.key !== 'Enter' || event.isComposing || event.target !== this.hexControl() || this.state.inline) return;
            event.preventDefault();
            this.apply();
        });
        this.listen(this.el, 'overlaychange', (event) => {
            if (event.target !== this.overlayElement()) return;
            this.state.open = event.detail.open;
            if (this.state.open) this.focusEditor();
            else this.restoreDraft();
            this.syncHexValidity();
        });
        this.listen(this.el, 'presentationchange', (event) => {
            if (event.target === this.overlayElement() && this.state.open) this.focusEditor(true);
        });
        this.listen(this.el.ownerDocument, 'reset', (event) => {
            const form = this.formControl()?.form ?? this.el.closest('form');
            if (!form || event.target !== form) return;
            setTimeout(() => {
                if (event.defaultPrevented || this.host.destroyed) return;
                const changed = this.state.value !== this.initial;
                this.applyExternal(this.initial);
                const model = this.el._x_model;
                if (changed || (model && normalizeHex(model.get()) !== this.initial)) publishValue(this.el, this.initial);
            }, 0);
        }, true);

        queueMicrotask(() => queueMicrotask(() => this.connect()));
    }

    mergeScope() {
        return {
            get value() { return this.state.value; },
            set value(value) {
                const normalized = normalizeHex(value);
                if (!normalized) return;
                this.setDraft(normalized);
                this.commit(normalized);
            },
            get draft() { return this.state.draft; },
            get hex() { return this.state.hex; },
            get hue() { return this.state.channels.hue; },
            get saturation() { return this.state.channels.saturation; },
            get lightness() { return this.state.channels.lightness; },
            get invalid() { return normalizeHex(this.state.hex) === null; },
            get disabled() { return this.state.disabled; },
            get readonly() { return this.state.readonly; },
            get open() { return this.state.open; },
            choose: this.choose,
            show: this.show,
            cancel: this.cancel,
            apply: this.apply,
            checkValidity: this.checkValidity,
            reportValidity: this.reportValidity,
        };
    }

    connect() {
        if (this.host.destroyed) return;
        const model = this.el._x_model;
        const bound = normalizeHex(model?.get());
        if (bound) this.initial = bound;
        this.applyExternal(this.initial);
        this.state.open = Boolean(this.overlay()?.state.open);
        watchHostModel(this, (value) => {
            const normalized = normalizeHex(value);
            if (normalized && normalized !== this.state.value) this.applyExternal(normalized);
        });
        this.syncOverlayRelation();
        this.syncEditorEvents();

        const observer = new MutationObserver((records) => {
            const controlsReplaced = records.some((record) => record.type === 'childList'
                && [...record.addedNodes, ...record.removedNodes].some((node) => node.nodeType === 1));
            const control = this.formControl();
            if (controlsReplaced || records.some((record) => record.target === control)) this.syncSubmission();
            if (controlsReplaced) {
                this.syncEditorEvents();
                this.syncHexValidity();
            }
            if (controlsReplaced || records.some((record) => record.attributeName === 'aria-controls')) this.syncOverlayRelation();
        });
        observer.observe(this.el, { subtree: true, childList: true, attributes: true, attributeFilter: ['value', 'aria-controls'] });
        this.onCleanup(() => observer.disconnect());
    }

    overlayElement() {
        return this.el.querySelector(':scope > [data-color-picker-overlay]');
    }

    overlay() {
        return Host.from(this.overlayElement())?.component('overlay');
    }

    syncOverlayRelation() {
        const overlay = this.overlay();
        const trigger = overlay?.anchorElement();
        const panelId = overlay?.panelElement()?.id;
        if (trigger && panelId && trigger.getAttribute('aria-controls') !== panelId) {
            trigger.setAttribute('aria-controls', panelId);
        }
    }

    owns(control) {
        const closest = control.closest?.('[data-color-picker]');
        return closest === this.el || !closest;
    }

    hexControl() {
        return [...this.el.querySelectorAll('[data-color-picker-hex]')].find((editor) => this.owns(editor));
    }

    formControl() {
        return this.el.querySelector(':scope > [data-color-picker-value]');
    }

    writable() {
        return !this.state.disabled && !this.state.readonly && (this.state.inline || this.state.open);
    }

    setDraft(value) {
        this.state.draft = value;
        this.state.hex = value;
        this.state.channels = hexToHsl(value, this.state.channels.hue);
        this.syncHexValidity();
    }

    restoreDraft() {
        this.setDraft(this.state.value);
    }

    syncSubmission() {
        const control = this.formControl();
        if (control && control.value !== this.state.value) control.value = this.state.value;
    }

    applyExternal(value) {
        this.state.value = value;
        this.restoreDraft();
        this.syncSubmission();
    }

    commit(value) {
        const changed = this.state.value !== value;
        this.state.value = value;
        this.syncSubmission();
        if (changed) publishValue(this.el, value);
        return changed;
    }

    syncEditorEvents() {
        const channels = [...this.el.querySelectorAll('[data-color-picker-channel]')].filter((control) => this.owns(control));
        const controls = new Set([this.overlayElement(), this.hexControl(), ...channels].filter(Boolean));
        for (const [control, dispose] of this.editorEvents) {
            if (controls.has(control)) continue;
            dispose();
            this.editorEvents.delete(control);
        }
        for (const control of controls) {
            if (this.editorEvents.has(control)) continue;
            const onEvent = (event) => {
                if (event.target === control) this.onEditorEvent(event);
            };
            control.addEventListener('input', onEvent);
            control.addEventListener('change', onEvent);
            this.editorEvents.set(control, () => {
                control.removeEventListener('input', onEvent);
                control.removeEventListener('change', onEvent);
            });
        }
    }

    onEditorEvent(event) {
        const control = event.target;
        if (control === this.overlayElement()) {
            event.stopPropagation();
            return;
        }
        const hex = control === this.hexControl();
        const channel = control.getAttribute?.('data-color-picker-channel');
        if (!hex && !Object.hasOwn(CHANNEL_LIMITS, channel)) return;
        event.stopPropagation();
        if (!this.writable()) return;
        if (hex) this.editHex(control.value, event.type === 'change');
        else this.editChannel(channel, control.value, event.type === 'change');
    }

    editHex(text, finalize) {
        this.state.hex = text;
        const value = normalizeHex(text);
        if (!value) {
            this.syncHexValidity();
            return;
        }
        this.state.draft = value;
        this.state.channels = hexToHsl(value, this.state.channels.hue);
        if (finalize) this.state.hex = value;
        this.syncHexValidity();
        if (this.state.inline) this.commit(value);
    }

    editChannel(channel, input, finalize) {
        const number = Number(input);
        if (!Number.isFinite(number)) return;
        this.state.channels[channel] = Math.min(CHANNEL_LIMITS[channel], Math.max(0, number));
        this.state.draft = hslToHex(this.state.channels);
        this.state.hex = this.state.draft;
        this.syncHexValidity();
        if (this.state.inline && finalize) this.commit(this.state.draft);
    }

    choose(value) {
        const normalized = normalizeHex(value);
        if (!normalized || !this.writable()) return false;
        this.setDraft(normalized);
        if (this.state.inline) this.commit(normalized);
        return true;
    }

    show() {
        if (this.state.disabled || this.state.readonly) return false;
        return this.overlay()?.show() ?? false;
    }

    apply() {
        if (!this.writable() || this.state.inline) return false;
        const value = normalizeHex(this.state.hex);
        if (!value || this.hexControl()?.validity.valid === false) {
            this.reportValidity();
            return false;
        }
        this.commit(value);
        this.overlay()?.hide({ restoreFocus: true });
        return true;
    }

    cancel() {
        this.restoreDraft();
        return this.overlay()?.hide({ restoreFocus: true }) ?? false;
    }

    focusEditor(onlyIfOutside = false) {
        globalThis.Alpine.nextTick(() => {
            if (!this.state.open || this.host.destroyed) return;
            const panel = this.overlay()?.panelElement();
            if (onlyIfOutside && panel?.contains(this.el.ownerDocument.activeElement)) return;
            this.hexControl()?.focus({ preventScroll: true });
        });
    }

    syncHexValidity() {
        const editor = this.hexControl();
        if (editor !== this.validityControl) {
            this.releaseHexValidity();
            this.validityControl = editor;
        }
        if (!editor) return;
        if (editor.validity.customError && editor.willValidate && editor.validationMessage !== this.ownedValidity) {
            this.ownedValidity = '';
            return;
        }
        const invalid = normalizeHex(this.state.hex) === null;
        const message = invalid ? this.attrs.get('data-color-invalid-message') || 'Enter a valid hex color.' : '';
        if (message !== this.ownedValidity) editor.setCustomValidity(message);
        this.ownedValidity = message;
    }

    checkValidity() {
        this.syncHexValidity();
        return this.hexControl()?.checkValidity() ?? true;
    }

    reportValidity() {
        this.syncHexValidity();
        const editor = this.hexControl();
        if (!editor) return true;
        if (editor.willValidate) editor.focus();
        return editor.reportValidity();
    }

    releaseHexValidity() {
        const editor = this.validityControl;
        if (editor && this.ownedValidity && (!editor.willValidate || editor.validationMessage === this.ownedValidity)) {
            editor.setCustomValidity('');
        }
        this.ownedValidity = '';
    }

    destroy() {
        for (const dispose of this.editorEvents.values()) dispose();
        this.editorEvents.clear();
        this.releaseHexValidity();
    }

    attributeChanged(name, oldValue, value) {
        if (name === 'disabled' || name === 'readonly') {
            this.state[name] = this.attrs.boolean(name);
            if (this.state[name] && this.state.open) this.cancel();
        }
        if (name === 'data-color-value' && !this.el._x_model) {
            const normalized = normalizeHex(value);
            if (normalized) this.applyExternal(normalized);
        }
    }
}
