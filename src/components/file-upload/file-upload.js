import { Component } from '../../component.js';
import {
    fileAccepted,
    fileCategory,
    fileExtension,
    fileFingerprint,
    formatFileSize,
    uploadProgress,
    uploadToken,
} from './records.js';

const FALSE_ERROR_VALUES = new Set(['false', '0', 'null', 'off', 'no']);
const TRUE_ERROR_VALUES = new Set(['', 'true', '1']);

let nextRecordId = 0;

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

function integerAttribute(attributes, name, fallback, min = 0) {
    const value = Number.parseInt(attributes.get(name), 10);
    if (!Number.isInteger(value)) return fallback;
    return Math.max(min, value);
}

function wireProperty(element) {
    const attribute = element.getAttributeNames().find((name) => (
        name === 'wire:model' || name.startsWith('wire:model.')
    ));
    return attribute ? element.getAttribute(attribute) : null;
}

function livewireComponent(element) {
    const root = element.closest('[wire\\:id]');
    const id = root?.getAttribute('wire:id');
    if (!id || !globalThis.Livewire?.find) return null;
    return globalThis.Livewire.find(id);
}

function modelHasValue(value) {
    if (Array.isArray(value)) return value.length > 0;
    return value !== null && value !== undefined && value !== '';
}

/**
 * Headless file selection. Markup, previews, and actions stay in the page.
 * Accepted files are mirrored onto a descendant file-control for forms.
 * wire:model uploads through Livewire, one file at a time.
 */
export class FileUpload extends Component {
    setup() {
        const error = resolveError(this.attrs);
        this.files = new Map();
        this.previewCleanups = new Map();
        this.tasks = new Set();
        this.activeUploads = 0;
        this.syncingForm = false;
        this.syncingModel = false;
        this.suppressRemoteRemoval = false;
        this.livewireHadValue = false;
        this.customValidityMessage = '';
        this.ownedValidityMessage = '';
        this.latchedInvalid = false;
        this.formControl = null;
        this.formControlComponent = null;
        this.formResetCleanup = null;
        this.state = this.reactive({
            items: [],
            dragging: false,
            validationVisible: error.active,
            validationMessage: error.message,
        });
    }

    mount() {
        const zone = () => this.dropzone();
        this.listen(this.el, 'dragenter', (event) => this.dragOver(event, zone()));
        this.listen(this.el, 'dragover', (event) => this.dragOver(event, zone()));
        this.listen(this.el, 'dragleave', (event) => this.dragLeave(event, zone()));
        this.listen(this.el, 'drop', (event) => this.dropped(event, zone()));
        queueMicrotask(() => queueMicrotask(() => this.initializeModel()));
    }

    mergeScope() {
        const component = this;
        return {
            get items() { return component.state.items; },
            get accepted() { return component.acceptedItems(); },
            get count() { return component.state.items.length; },
            get progress() { return component.aggregateProgress(); },
            get dragging() { return component.state.dragging; },
            get invalid() { return component.state.validationVisible; },
            get validationMessage() {
                return component.formControl?.validationMessage || component.state.validationMessage || '';
            },
            get disabled() { return component.isDisabled(); },
            get multiple() { return component.isMultiple(); },
            get manual() { return component.isManual(); },
            get transport() { return component.isLivewire() ? 'livewire' : 'form'; },
            get formControl() { return component.formControl; },
            openPicker: this.openPicker,
            add: this.add,
            remove: this.remove,
            clear: this.clear,
            upload: this.upload,
            uploadAll: this.uploadAll,
            retry: this.retry,
            cancel: this.cancel,
            file: this.file,
            checkValidity: this.checkValidity,
            reportValidity: this.reportValidity,
            setCustomValidity: this.setCustomValidity,
        };
    }

    initializeModel() {
        if (!this.el.isConnected) return;
        if (this.isLivewire()) {
            this.watchLivewireModel();
            return;
        }
        this.watchAlpineModel();
    }

    watchLivewireModel() {
        const Alpine = globalThis.Alpine;
        const model = this.el._x_model;
        if (!Alpine?.effect || !model?.get) return;
        this.livewireHadValue = modelHasValue(model.get());
        const runner = Alpine.effect(() => {
            const present = modelHasValue(model.get());
            queueMicrotask(() => {
                if (this.livewireHadValue && !present && this.state.items.length) {
                    this.clearFromServer();
                }
                this.livewireHadValue = present;
            });
        });
        this.onCleanup(() => Alpine.release?.(runner));
    }

    watchAlpineModel() {
        const Alpine = globalThis.Alpine;
        const model = this.el._x_model;
        if (!model?.get) return;
        this.applyModelFiles(model.get());
        if (!Alpine?.effect) return;
        const runner = Alpine.effect(() => {
            const files = model.get();
            queueMicrotask(() => this.applyModelFiles(files));
        });
        this.onCleanup(() => Alpine.release?.(runner));
    }

    applyModelFiles(files) {
        if (this.syncingModel || this.isLivewire() || !Array.isArray(files)) return;
        if (!files.every((file) => file instanceof File)) return;
        if (this.sameFiles(files)) return;
        this.syncingModel = true;
        try {
            this.discardAll({ remote: false });
            this.insert(files);
        } finally {
            queueMicrotask(() => { this.syncingModel = false; });
        }
        this.afterChange({ upload: false });
    }

    dropzone() {
        return this.el.querySelector('[data-x-file-dropzone]') || this.el;
    }

    allowDrop() {
        return !this.attrs.has('allow-drop') || this.attrs.boolean('allow-drop');
    }

    isMultiple() {
        return this.attrs.boolean('multiple')
            || this.el.hasAttribute('multiple')
            || Boolean(this.formControl?.multiple);
    }

    isDisabled() {
        return this.attrs.boolean('disabled') || this.el.hasAttribute('disabled');
    }

    isReadOnly() {
        return this.attrs.boolean('readonly') || this.el.hasAttribute('readonly');
    }

    isManual() {
        return this.attrs.boolean('manual');
    }

    isLivewire() {
        return wireProperty(this.el) !== null;
    }

    acceptValue() {
        return this.formControl?.getAttribute('accept') || this.attrs.get('accept') || '';
    }

    maxFiles() {
        if (!this.isMultiple()) return 1;
        return integerAttribute(this.attrs, 'max-files', Number.MAX_SAFE_INTEGER, 1);
    }

    maxFileSize() {
        if (!this.attrs.has('max-file-size')) return 0;
        return integerAttribute(this.attrs, 'max-file-size', 0, 0);
    }

    minFileSize() {
        if (!this.attrs.has('min-file-size')) return 0;
        return integerAttribute(this.attrs, 'min-file-size', 0, 0);
    }

    allowDuplicates() {
        return this.attrs.boolean('allow-duplicates');
    }

    locale() {
        return document.documentElement.lang || 'en-US';
    }

    acceptedItems() {
        return this.state.items.filter((item) => item.status !== 'rejected');
    }

    file(id) {
        return this.find(id);
    }

    find(id) {
        return this.state.items.find((item) => item.id === id) ?? null;
    }

    openPicker() {
        if (this.isDisabled() || this.isReadOnly()) return false;
        this.formControl?.click();
        return true;
    }

    add(files) {
        if (this.isDisabled() || this.isReadOnly()) return false;
        const list = [...(files ?? [])].filter((file) => file instanceof File);
        if (list.length === 0) return false;
        this.insert(list);
        this.afterChange();
        return true;
    }

    insert(list) {
        const replacing = !this.isMultiple() && list.some((file) => this.passesTypeAndSize(file));
        const seen = new Set(replacing ? [] : this.fingerprints());
        const entries = [];
        for (const file of list) {
            const entry = this.inspect(file, seen);
            entries.push(entry);
            if (entry.errors.length === 0) seen.add(entry.fingerprint);
        }
        if (replacing) this.discardAccepted();

        let room = this.maxFiles() - this.acceptedItems().length;
        for (const entry of entries) {
            if (entry.errors.length === 0 && room <= 0) entry.errors.push('Too many files selected.');
            if (entry.errors.length === 0) room -= 1;
            this.createRecord(entry.file, entry.errors.length ? 'rejected' : 'queued', entry.errors);
        }
    }

    passesTypeAndSize(file) {
        if (!fileAccepted(file, this.acceptValue())) return false;
        const max = this.maxFileSize();
        const min = this.minFileSize();
        if (max && file.size > max) return false;
        if (min && file.size < min) return false;
        return true;
    }

    inspect(file, seen) {
        const errors = [];
        if (!fileAccepted(file, this.acceptValue())) errors.push('This file type is not accepted.');
        const max = this.maxFileSize();
        const min = this.minFileSize();
        if (max && file.size > max) errors.push('This file is too large.');
        if (min && file.size < min) errors.push('This file is too small.');
        const fingerprint = fileFingerprint(file);
        if (!this.allowDuplicates() && seen.has(fingerprint)) {
            errors.push('This file has already been selected.');
        }
        return { file, errors, fingerprint };
    }

    fingerprints() {
        const fingerprints = [];
        for (const item of this.acceptedItems()) {
            const file = this.files.get(item.id);
            if (file) fingerprints.push(fileFingerprint(file));
        }
        return fingerprints;
    }

    createRecord(file, status, errors) {
        const id = `file-${++nextRecordId}`;
        const previewUrl = this.previewFor(file, id);
        const component = this;
        this.files.set(id, file);
        this.state.items.push({
            id,
            name: file.name,
            size: file.size,
            sizeText: formatFileSize(file.size, this.locale()),
            type: file.type || 'application/octet-stream',
            extension: fileExtension(file),
            category: fileCategory(file),
            previewUrl,
            previewable: Boolean(previewUrl),
            status,
            progress: 0,
            errors: [...errors],
            token: '',
            attempt: 0,
            remove() { return component.remove(id); },
            upload() { return component.upload(id); },
            retry() { return component.retry(id); },
            cancel() { return component.cancel(id); },
        });
        return this.find(id);
    }

    previewFor(file, id) {
        if (!String(file.type ?? '').startsWith('image/') || !globalThis.URL?.createObjectURL) return '';
        try {
            const url = globalThis.URL.createObjectURL(file);
            this.previewCleanups.set(id, () => globalThis.URL.revokeObjectURL(url));
            return url;
        } catch {
            return '';
        }
    }

    remove(id, { remote = true, silent = false, sync = true } = {}) {
        const record = this.find(id);
        if (!record) return false;
        if (record.status === 'uploading') this.cancel(id);
        const token = record.token;
        this.revoke(id);
        this.files.delete(id);
        if (remote && !this.suppressRemoteRemoval && token && this.isLivewire()) {
            livewireComponent(this.el)?.removeUpload?.(wireProperty(this.el), token, () => {}, () => {});
        }
        this.state.items = this.state.items.filter((item) => item.id !== id);
        if (sync) this.afterChange({ upload: false });
        if (!silent) this.emit('fileremove', record);
        return true;
    }

    clear() {
        this.discardAll({ remote: true });
        this.afterChange({ upload: false });
        return true;
    }

    discardAccepted() {
        for (const item of [...this.acceptedItems()]) {
            this.remove(item.id, { silent: true, sync: false });
        }
    }

    discardAll({ remote }) {
        for (const item of [...this.state.items]) {
            this.remove(item.id, { remote, silent: true, sync: false });
        }
    }

    clearFromServer() {
        this.suppressRemoteRemoval = true;
        try {
            this.discardAll({ remote: false });
        } finally {
            this.suppressRemoteRemoval = false;
        }
        this.syncFormFiles();
        this.syncValidity();
        this.emit('fileschange');
    }

    upload(id) {
        if (!this.isLivewire() || this.isDisabled() || this.isReadOnly()) return false;
        const record = this.find(id);
        if (!record || !['queued', 'error', 'cancelled'].includes(record.status)) return false;
        record.status = 'queued';
        record.progress = 0;
        record.errors = [];
        record.attempt += 1;
        this.syncValidity();
        this.pump();
        return true;
    }

    uploadAll() {
        const ids = this.state.items.filter((item) => item.status === 'queued').map((item) => item.id);
        let changed = false;
        for (const id of ids) changed = this.upload(id) || changed;
        return changed;
    }

    retry(id) {
        return this.upload(id);
    }

    cancel(id) {
        const record = this.find(id);
        if (!record || record.status !== 'uploading') return false;
        record.status = 'cancelled';
        this.finishTask(id);
        livewireComponent(this.el)?.cancelUpload?.(wireProperty(this.el));
        this.syncValidity();
        this.emit('uploadcancel', record);
        this.pump();
        return true;
    }

    pump() {
        if (!this.isLivewire()) return;
        while (this.activeUploads < 1) {
            const record = this.state.items.find((item) => (
                item.status === 'queued' && item.attempt > 0 && !this.tasks.has(item.id)
            ));
            if (!record) break;
            this.startUpload(record);
        }
    }

    startUpload(record) {
        const property = wireProperty(this.el);
        const wire = livewireComponent(this.el);
        const file = this.files.get(record.id);
        const attempt = record.attempt;
        if (!property || !wire?.upload || !file) {
            this.failUpload(record.id, attempt);
            return;
        }

        record.status = 'uploading';
        record.progress = 0;
        this.activeUploads += 1;
        this.tasks.add(record.id);
        this.syncValidity();
        this.emit('uploadstart', record);

        const finish = (token) => this.succeedUpload(record.id, attempt, token);
        const error = () => this.failUpload(record.id, attempt);
        const progress = (event) => this.noteProgress(record.id, attempt, event);
        const cancelled = () => this.noteCancelled(record.id, attempt);

        try {
            // upload() replaces a single property. Multiple properties append one file at a time.
            if (this.isMultiple() && typeof wire.uploadMultiple === 'function') {
                wire.uploadMultiple(property, [file], finish, error, progress, cancelled);
            } else {
                wire.upload(property, file, finish, error, progress, cancelled);
            }
        } catch {
            this.failUpload(record.id, attempt);
        }
    }

    succeedUpload(id, attempt, token) {
        const record = this.find(id);
        if (!record || record.attempt !== attempt || record.status === 'cancelled') return;
        record.status = 'uploaded';
        record.progress = 100;
        record.token = uploadToken(token);
        record.errors = [];
        this.finishTask(id);
        this.syncValidity();
        this.emit('uploadsuccess', record);
        this.pump();
    }

    failUpload(id, attempt) {
        const record = this.find(id);
        if (!record || record.attempt !== attempt || record.status === 'cancelled') return;
        record.status = 'error';
        record.errors = ['The file failed to upload.'];
        this.finishTask(id);
        this.syncValidity();
        this.emit('uploaderror', record);
        this.pump();
    }

    noteProgress(id, attempt, event) {
        const record = this.find(id);
        if (!record || record.attempt !== attempt || record.status !== 'uploading') return;
        record.progress = Math.max(0, Math.min(100, Number(uploadProgress(event)) || 0));
        this.emit('uploadprogress', record);
    }

    noteCancelled(id, attempt) {
        const record = this.find(id);
        if (!record || record.attempt !== attempt || record.status === 'cancelled') return;
        record.status = 'cancelled';
        this.finishTask(id);
        this.syncValidity();
        this.emit('uploadcancel', record);
        this.pump();
    }

    finishTask(id) {
        if (!this.tasks.has(id)) return;
        this.tasks.delete(id);
        this.activeUploads = Math.max(0, this.activeUploads - 1);
    }

    aggregateProgress() {
        const items = this.acceptedItems();
        if (items.length === 0) return 0;
        const total = items.reduce((sum, item) => {
            if (item.status === 'uploaded') return sum + 100;
            if (item.status === 'uploading') return sum + (Number(item.progress) || 0);
            return sum;
        }, 0);
        return Math.round(total / items.length);
    }

    hasPendingUploads() {
        return this.state.items.some((item) => (
            item.status === 'uploading' || (item.status === 'queued' && item.attempt > 0)
        ));
    }

    afterChange({ upload = true } = {}) {
        this.syncFormFiles();
        this.syncAlpineModel();
        this.syncValidity();
        this.emit('fileschange');
        if (upload && this.isLivewire() && !this.isManual()) this.uploadAll();
    }

    sameFiles(files) {
        const current = this.acceptedItems()
            .map((item) => this.files.get(item.id))
            .filter(Boolean);
        if (current.length !== files.length) return false;
        return current.every((file, index) => (
            file === files[index] || fileFingerprint(file) === fileFingerprint(files[index])
        ));
    }

    syncAlpineModel() {
        if (this.isLivewire() || !this.el._x_model || this.syncingModel) return;
        const files = this.acceptedItems()
            .map((item) => this.files.get(item.id))
            .filter(Boolean);
        this.syncingModel = true;
        try {
            this.el._x_model.set(files);
        } finally {
            queueMicrotask(() => { this.syncingModel = false; });
        }
    }

    syncFormFiles() {
        const input = this.formControl;
        if (!input) return;
        this.syncingForm = true;
        try {
            if (this.isLivewire()) {
                input.value = '';
                return;
            }
            const transfer = new DataTransfer();
            for (const item of this.acceptedItems()) {
                const file = this.files.get(item.id);
                if (file) transfer.items.add(file);
            }
            input.files = transfer.files;
        } finally {
            this.syncingForm = false;
        }
    }

    syncValidity() {
        const error = resolveError(this.attrs);
        let message = this.customValidityMessage;
        if (!message && error.message) message = error.message;
        if (!message) {
            const rejected = this.state.items.find((item) => (
                (item.status === 'rejected' || item.status === 'error') && item.errors.length > 0
            ));
            if (rejected) message = rejected.errors[0];
        }
        const pending = !message && this.isLivewire() && this.hasPendingUploads()
            ? 'Wait for files to finish uploading before submitting.'
            : '';
        const validityMessage = message || pending;
        const control = this.formControl;
        if (control) {
            if (this.ownedValidityMessage && control.validationMessage === this.ownedValidityMessage) {
                control.setCustomValidity('');
            }
            if (validityMessage) control.setCustomValidity(validityMessage);
        }
        this.ownedValidityMessage = validityMessage;

        const showNow = error.active || Boolean(message);
        if (showNow) {
            this.state.validationVisible = true;
            this.state.validationMessage = message || error.message || '';
            return;
        }
        if (this.latchedInvalid && validityMessage) {
            this.state.validationVisible = true;
            this.state.validationMessage = control?.validationMessage || validityMessage;
            return;
        }
        this.latchedInvalid = false;
        this.state.validationVisible = false;
        this.state.validationMessage = '';
    }

    formControlInvalid() {
        this.latchedInvalid = true;
        this.syncValidity();
    }

    checkValidity() {
        this.syncValidity();
        return this.formControl?.checkValidity() ?? !this.ownedValidityMessage;
    }

    reportValidity() {
        this.syncValidity();
        const valid = this.formControl?.reportValidity() ?? !this.ownedValidityMessage;
        if (!valid) this.formControlInvalid();
        return valid;
    }

    setCustomValidity(message = '') {
        this.customValidityMessage = String(message ?? '');
        this.syncValidity();
        return true;
    }

    registerFormControl(component) {
        this.formControlComponent = component;
        this.formControl = component.el;
        this.bindFormReset();
        this.syncFormFiles();
        this.syncValidity();
    }

    unregisterFormControl(component) {
        if (this.formControlComponent !== component) return;
        this.formResetCleanup?.();
        this.formResetCleanup = null;
        this.formControl = null;
        this.formControlComponent = null;
    }

    bindFormReset() {
        const form = this.formControl?.form ?? null;
        if (this.formResetCleanup?.form === form) return;
        this.formResetCleanup?.();
        this.formResetCleanup = null;
        if (!form) return;

        const reset = () => queueMicrotask(() => this.clear());
        form.addEventListener('reset', reset);
        const cleanup = () => form.removeEventListener('reset', reset);
        cleanup.form = form;
        this.formResetCleanup = cleanup;
    }

    dragOver(event, zone) {
        if (!this.allowDrop() || this.isDisabled() || this.isReadOnly()) return;
        if (!zone.contains(event.target)) return;
        event.preventDefault();
        if (event.dataTransfer) event.dataTransfer.dropEffect = 'copy';
        this.state.dragging = true;
    }

    dragLeave(event, zone) {
        const next = event.relatedTarget;
        if (next && zone.contains(next)) return;
        this.state.dragging = false;
    }

    dropped(event, zone) {
        if (!this.allowDrop() || this.isDisabled() || this.isReadOnly()) return;
        if (!zone.contains(event.target) && event.target !== zone) return;
        event.preventDefault();
        this.state.dragging = false;
        const files = [...(event.dataTransfer?.files ?? [])];
        if (files.length) this.add(files);
    }

    emit(name, item = null) {
        const detail = { items: [...this.state.items] };
        if (item) {
            detail.item = item;
            if (name === 'uploadprogress') detail.progress = item.progress;
        }
        this.el.dispatchEvent(new CustomEvent(name, { bubbles: true, detail }));
    }

    attributeChanged(name) {
        if (name === 'error' || name === 'disabled' || name === 'readonly' || name === 'multiple') {
            this.syncValidity();
        }
    }

    revoke(id) {
        this.previewCleanups.get(id)?.();
        this.previewCleanups.delete(id);
    }

    destroy() {
        for (const id of [...this.previewCleanups.keys()]) this.revoke(id);
        this.formResetCleanup?.();
        this.formResetCleanup = null;
        this.files.clear();
    }
}
