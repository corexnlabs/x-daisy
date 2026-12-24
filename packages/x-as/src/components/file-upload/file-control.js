import { Component } from '../../component.js';

/**
 * Native file input owned by a parent file-upload.
 *
 * The parent writes accepted files onto this input for form submission.
 * Livewire uploads leave it unnamed and empty.
 */
export class FileControl extends Component {
    static scoped = false;

    setup() {
        if (this.el.localName !== 'input' || this.el.type !== 'file') {
            throw new Error("Component 'file-control' requires an <input type=\"file\"> host.");
        }

        this.upload = this.owner('file-upload');
        if (!this.upload) {
            throw new Error("Component 'file-control' requires an ancestor component 'file-upload'.");
        }
    }

    mount() {
        this.upload.registerFormControl(this);
        this.listen(this.el, 'change', () => this.filesChosen());
        this.listen(this.el, 'invalid', () => this.upload?.formControlInvalid());
    }

    filesChosen() {
        if (!this.upload || this.upload.syncingForm) return;
        const files = [...(this.el.files ?? [])];
        this.upload.syncingForm = true;
        this.el.value = '';
        this.upload.syncingForm = false;
        if (files.length === 0 || this.upload.sameFiles(files)) return;
        this.upload.add(files);
    }

    attributeChanged() {
        this.upload?.syncValidity();
    }

    destroy() {
        this.upload?.unregisterFormControl(this);
        this.upload = null;
    }
}
