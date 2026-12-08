import Alpine from 'alpinejs';
import { afterEach, beforeAll, describe, expect, it, vi } from 'vitest';
import xas from '../src/index.js';

async function settle() {
    await Promise.resolve();
    await Promise.resolve();
    await Alpine.nextTick();
    await Promise.resolve();
    await Promise.resolve();
}

function mount(html) {
    document.body.innerHTML = html;
    Alpine.initTree(document.body);
    return document.body.firstElementChild;
}

function read(el, expression) {
    return Alpine.evaluate(el, expression);
}

function file(name, type, contents = 'hello') {
    return new File([contents], name, { type, lastModified: 1 });
}

beforeAll(() => {
    globalThis.Alpine = Alpine;
    Alpine.plugin(xas);
});

afterEach(async () => {
    Alpine.destroyTree(document.body);
    document.body.replaceChildren();
    delete globalThis.Livewire;
    vi.restoreAllMocks();
    await settle();
});

describe('headless file upload', () => {
    it('publishes an image preview and revokes it when the file is removed', async () => {
        const create = vi.fn(() => 'blob:preview');
        const revoke = vi.fn();
        vi.stubGlobal('URL', { createObjectURL: create, revokeObjectURL: revoke });

        const root = mount(`
            <div x-data x-as="file-upload">
                <input type="file" x-as="file-control" accept="image/*">
            </div>
        `);
        await settle();

        const image = file('pixel.png', 'image/png');
        read(root, '$fileUpload').add([image]);
        await settle();

        expect(create).toHaveBeenCalledWith(image);
        expect(read(root, '$fileUpload.items[0].previewUrl')).toBe('blob:preview');
        expect(read(root, '$fileUpload.items[0].previewable')).toBe(true);
        expect(read(root, '$fileUpload.items[0].category')).toBe('image');
        expect(root.querySelector('input').files).toHaveLength(1);

        read(root, '$fileUpload.items[0]').remove();
        await settle();

        expect(revoke).toHaveBeenCalledWith('blob:preview');
        expect(read(root, '$fileUpload.count')).toBe(0);
        expect(root.querySelector('input').files).toHaveLength(0);
    });

    it('keeps a category and no preview for a non-image file', async () => {
        const create = vi.fn(() => 'blob:preview');
        vi.stubGlobal('URL', { createObjectURL: create, revokeObjectURL: vi.fn() });

        const root = mount(`
            <div x-data x-as="file-upload">
                <input type="file" x-as="file-control">
            </div>
        `);
        await settle();

        read(root, '$fileUpload').add([file('notes.pdf', 'application/pdf')]);
        await settle();

        expect(create).not.toHaveBeenCalled();
        expect(read(root, '$fileUpload.items[0].previewUrl')).toBe('');
        expect(read(root, '$fileUpload.items[0].category')).toBe('pdf');
        expect(read(root, '$fileUpload.items[0].extension')).toBe('PDF');
        expect(read(root, '$fileUpload.items[0].sizeText')).not.toBe('');
    });

    it('rejects the wrong type, size, duplicates, and files past the cap', async () => {
        const root = mount(`
            <div x-data x-as="file-upload" multiple max-files="1" max-file-size="4" accept="image/*">
                <input type="file" x-as="file-control" accept="image/*">
            </div>
        `);
        await settle();

        const image = file('pixel.png', 'image/png', '1234');
        read(root, '$fileUpload').add([
            file('notes.txt', 'text/plain', '1234'),
            file('big.png', 'image/png', '12345'),
            image,
            image,
            file('other.png', 'image/png', '12'),
        ]);
        await settle();

        const items = read(root, '$fileUpload.items');
        expect(items.map((item) => item.errors[0])).toEqual([
            'This file type is not accepted.',
            'This file is too large.',
            undefined,
            'This file has already been selected.',
            'Too many files selected.',
        ]);
        expect(items[2].status).toBe('queued');
        expect(read(root, '$fileUpload.accepted')).toHaveLength(1);
        expect(root.querySelector('input').files).toHaveLength(1);
        expect(read(root, '$fileUpload.invalid')).toBe(true);
        expect(read(root, '$fileUpload.validationMessage')).toBe('This file type is not accepted.');
    });

    it('replaces the current file when only one is allowed', async () => {
        const root = mount(`
            <form>
                <div x-data x-as="file-upload">
                    <input type="file" x-as="file-control" name="avatar">
                </div>
            </form>
        `).querySelector('[x-as="file-upload"]');
        await settle();

        read(root, '$fileUpload').add([file('one.png', 'image/png')]);
        read(root, '$fileUpload').add([file('two.png', 'image/png')]);
        await settle();

        expect(read(root, '$fileUpload.items').map((item) => item.name)).toEqual(['two.png']);
        expect(root.querySelector('input').files[0].name).toBe('two.png');
    });

    it('syncs accepted files through x-model and the native input', async () => {
        const root = mount(`
            <div x-data="{ files: [] }" x-as="file-upload" x-model="files" multiple>
                <input type="file" x-as="file-control" name="docs">
            </div>
        `);
        await settle();

        const first = file('a.txt', 'text/plain');
        read(root, '$fileUpload').add([first]);
        await settle();

        expect(read(root, 'files')).toHaveLength(1);
        expect(read(root, 'files[0].name')).toBe('a.txt');
        expect(root.querySelector('input').files[0]).toBe(first);

        const input = root.querySelector('input');
        const second = file('b.txt', 'text/plain');
        const transfer = new DataTransfer();
        transfer.items.add(second);
        input.files = transfer.files;
        input.dispatchEvent(new Event('change', { bubbles: true }));
        await settle();

        expect(read(root, '$fileUpload.items').map((item) => item.name)).toEqual(['a.txt', 'b.txt']);
        expect(read(root, 'files').map((entry) => entry.name)).toEqual(['a.txt', 'b.txt']);
    });

    it('adds dropped files and tracks dragging on the dropzone', async () => {
        const root = mount(`
            <div x-data x-as="file-upload">
                <div data-x-file-dropzone></div>
                <input type="file" x-as="file-control">
            </div>
        `);
        await settle();

        const zone = root.querySelector('[data-x-file-dropzone]');
        const dropped = file('drop.txt', 'text/plain');
        const transfer = new DataTransfer();
        transfer.items.add(dropped);
        const drag = (type) => {
            const event = new DragEvent(type, { bubbles: true, cancelable: true });
            Object.defineProperty(event, 'dataTransfer', { value: transfer });
            return event;
        };
        zone.dispatchEvent(drag('dragover'));
        expect(read(root, '$fileUpload.dragging')).toBe(true);

        zone.dispatchEvent(drag('drop'));
        await settle();

        expect(read(root, '$fileUpload.dragging')).toBe(false);
        expect(read(root, '$fileUpload.items[0].name')).toBe('drop.txt');
    });

    it('uploads through Livewire, then removes, cancels, and clears from the server', async () => {
        const calls = [];
        const wire = {
            upload: vi.fn((property, uploaded, finish, error, progress) => {
                calls.push({ property, uploaded, finish, error, progress });
            }),
            uploadMultiple: vi.fn(),
            removeUpload: vi.fn((property, token, finish) => finish?.()),
            cancelUpload: vi.fn(),
        };
        globalThis.Livewire = { find: () => wire };

        document.body.innerHTML = `
            <div wire:id="cmp" x-data x-as="file-upload" wire:model="photos" multiple manual>
                <input type="file" x-as="file-control">
            </div>
        `;
        const root = document.body.firstElementChild;
        const box = Alpine.reactive({ value: null });
        root._x_model = {
            get: () => box.value,
            set: (value) => { box.value = value; },
        };
        Alpine.initTree(document.body);
        await settle();

        const changes = [];
        root.addEventListener('fileschange', () => changes.push('change'));
        root.addEventListener('uploadsuccess', (event) => changes.push(event.detail.item.token));

        read(root, '$fileUpload').add([file('one.png', 'image/png'), file('two.png', 'image/png')]);
        await settle();
        expect(wire.uploadMultiple).not.toHaveBeenCalled();
        expect(read(root, '$fileUpload.items').every((item) => item.status === 'queued')).toBe(true);

        read(root, '$fileUpload').uploadAll();
        await settle();
        expect(wire.uploadMultiple).toHaveBeenCalledTimes(1);
        expect(calls).toHaveLength(0);
        expect(wire.uploadMultiple.mock.calls[0][0]).toBe('photos');
        expect(wire.uploadMultiple.mock.calls[0][1][0].name).toBe('one.png');

        wire.uploadMultiple.mock.calls[0][4]({ detail: { progress: 40 } });
        expect(read(root, '$fileUpload.items[0].progress')).toBe(40);

        box.value = 'tmp-one';
        wire.uploadMultiple.mock.calls[0][2](['tmp-one']);
        await settle();
        expect(read(root, '$fileUpload.items[0].status')).toBe('uploaded');
        expect(read(root, '$fileUpload.items[0].token')).toBe('tmp-one');
        expect(wire.uploadMultiple).toHaveBeenCalledTimes(2);
        expect(changes).toContain('tmp-one');

        read(root, '$fileUpload.items[0]').remove();
        await settle();
        expect(wire.removeUpload).toHaveBeenCalledWith('photos', 'tmp-one', expect.any(Function), expect.any(Function));

        const second = wire.uploadMultiple.mock.calls[1];
        read(root, '$fileUpload.items[0]').cancel();
        second[5]();
        await settle();
        expect(wire.cancelUpload).toHaveBeenCalledWith('photos');
        expect(read(root, '$fileUpload.items[0].status')).toBe('cancelled');

        box.value = null;
        await settle();
        expect(read(root, '$fileUpload.count')).toBe(0);
        expect(wire.removeUpload).toHaveBeenCalledTimes(1);
    });

    it('shows an error attribute and blocks submit while an upload is in flight', async () => {
        globalThis.Livewire = {
            find: () => ({
                upload: (_property, _file, _finish, _error, _progress) => {},
                uploadMultiple: () => {},
            }),
        };
        const root = mount(`
            <div wire:id="cmp" x-data x-as="file-upload" wire:model="avatar" error="Choose a portrait">
                <input type="file" x-as="file-control" required>
            </div>
        `);
        await settle();

        expect(read(root, '$fileUpload.invalid')).toBe(true);
        expect(read(root, '$fileUpload.validationMessage')).toBe('Choose a portrait');

        root.removeAttribute('error');
        await settle();
        read(root, '$fileUpload').add([file('one.png', 'image/png')]);
        await settle();

        expect(read(root, '$fileUpload.items[0].status')).toBe('uploading');
        expect(root.querySelector('input').validationMessage).toBe('Wait for files to finish uploading before submitting.');
        expect(read(root, '$fileUpload.invalid')).toBe(false);

        root.querySelector('input').dispatchEvent(new Event('invalid', { cancelable: true }));
        await settle();
        expect(read(root, '$fileUpload.invalid')).toBe(true);
        expect(read(root, '$fileUpload.validationMessage')).toBe('Wait for files to finish uploading before submitting.');
    });

    it('clears files and revokes previews when the form resets', async () => {
        const revoke = vi.fn();
        vi.stubGlobal('URL', { createObjectURL: () => 'blob:preview', revokeObjectURL: revoke });
        const form = mount(`
            <form>
                <div x-data x-as="file-upload">
                    <input type="file" x-as="file-control">
                </div>
            </form>
        `);
        const root = form.querySelector('[x-as="file-upload"]');
        await settle();

        read(root, '$fileUpload').add([file('pixel.png', 'image/png')]);
        await settle();
        form.reset();
        await settle();

        expect(read(root, '$fileUpload.count')).toBe(0);
        expect(revoke).toHaveBeenCalledWith('blob:preview');
    });
});
