import { Controller } from '@hotwired/stimulus';
import TextareaEditorModule from 'textarea-editor';

const TextareaEditor =
    (TextareaEditorModule as any).default ?? TextareaEditorModule;

/**
 * Controller to power file uploads in the text editor.
 *
 * @internal
 */
export default class extends Controller<HTMLElement> {
    static targets = ['input'];

    static values = {
        url: String,
    };

    declare readonly inputTarget: HTMLTextAreaElement;
    declare readonly urlValue: string;

    private editor?: typeof TextareaEditor;

    connect() {
        this.editor = new TextareaEditor(this.inputTarget);

        this.inputTarget.addEventListener('drop', this.onDrop);
        this.inputTarget.addEventListener('paste', this.onPaste);
    }

    disconnect() {
        this.inputTarget.removeEventListener('drop', this.onDrop);
        this.inputTarget.removeEventListener('paste', this.onPaste);
    }

    private onDrop = (e: DragEvent) => {
        if (e.dataTransfer?.files.length) {
            e.preventDefault();
            Array.from(e.dataTransfer.files).forEach((file) =>
                this.uploadFile(file),
            );
        }
    };

    private onPaste = (e: ClipboardEvent) => {
        if (e.clipboardData?.files.length) {
            e.preventDefault();
            Array.from(e.clipboardData.files).forEach((file) =>
                this.uploadFile(file),
            );
        }
    };

    chooseFiles() {
        const input = document.createElement('input');
        input.type = 'file';
        input.multiple = true;
        input.hidden = true;
        document.body.appendChild(input);
        input.addEventListener('change', () => {
            if (input.files) {
                Array.from(input.files).forEach((file) =>
                    this.uploadFile(file),
                );
            }
        });
        input.click();
        input.remove();
    }

    async uploadFile(file: File) {
        if (!this.editor) return;

        // SVGs are stored as inert text, so link to them rather than embedding them.
        const prefix =
            file.type.startsWith('image/') && file.type !== 'image/svg+xml'
                ? '!'
                : '';
        // Escape Markdown so names like "draft].pdf" don't break the link. Image
        // alt text isn't formatted and doesn't unescape pipes, so leave them.
        const name = file.name.replace(
            prefix ? /[\\`*_~^<>[\]]/g : /[\\`*_~^<>|[\]]/g,
            '\\$&',
        );
        // Unique so same-named files (even from restored drafts) don't swap places.
        const id = Math.random().toString(36).slice(2, 10);
        const placeholder = `${prefix}[Uploading ${name}](#${id})`;
        const [selectionStart, selectionEnd] = this.editor.range();
        const before = this.inputTarget.value.slice(0, selectionStart);
        const after = this.inputTarget.value.slice(selectionEnd);
        let separator = '';

        if (before && !before.endsWith('\n\n')) {
            separator = before.endsWith('\n') ? '\n' : '\n\n';
        }

        // Reuse up to two existing newlines and leave the cursor in the next paragraph.
        const reused = after.match(/^\n{0,2}/)![0];
        const rest = after.slice(reused.length);
        const block = placeholder + '\n\n';
        const inserted = separator + block;
        this.editor
            .range([selectionStart, selectionEnd + reused.length])
            .insert(inserted);

        const body = new FormData();
        body.append('file', file);
        let replacement = '';

        try {
            const data = await Waterhole.fetch
                .post(this.urlValue, { body })
                .json<{ url: string }>();

            replacement = `${prefix}[${name}](${data.url})`;
        } catch (e) {}

        const value = this.inputTarget.value;
        const index = value.indexOf(placeholder);
        if (index === -1) return;

        // If the upload failed, remove the placeholder and the newlines after it.
        // If the text after it is also unchanged, undo the insertion exactly,
        // including the separator before it. Otherwise keep the separator so
        // that anything inserted after it (like another upload) isn't joined
        // onto the previous paragraph.
        const remove = !replacement && value.startsWith(block, index);
        const exact =
            remove && value.slice(index - separator.length) === inserted + rest;
        const start = exact ? index - separator.length : index;
        const end = index + (remove ? block : placeholder).length;
        const text = exact ? reused : remove ? '' : replacement;

        const delta = text.length - (end - start);
        const range = this.editor.range().map((position: number) => {
            if (position <= start) return position;
            if (position >= end) return position + delta;
            return start + text.length;
        });
        this.editor.range([start, end]).insert(text).range(range);
    }
}
