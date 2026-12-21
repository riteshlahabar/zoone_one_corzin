/**
 * <zo-rich-text>: a text box with a formatting toolbar (x-panel.rich-text).
 *
 * The <textarea> inside it stays the field. Its text is read when the editor
 * starts, and every change is written back to it as clean HTML with the event a
 * person's own typing would send, so wire:model and validation work as they do
 * for any other textarea. The editor itself is in wire:ignore.
 */
(function () {
    'use strict';

    if (window.customElements.get('zo-rich-text')) {
        return;
    }

    var BLANK = '<p><br></p>';
    var clean = window.ZooRichText;

    class RichText extends HTMLElement {
        connectedCallback() {
            if (!this.field) {
                this.field = this.querySelector(':scope > textarea');
                this.editor = this.querySelector('[data-rich-editor]');
                this.buttons = Array.from(this.querySelectorAll('[data-rich-command]'));
                this.observer = new MutationObserver(() => this.sync());
                this.onSelection = () => this.readSelection();
                this.touched = false;
                this.listen();
                this.load();
            }

            document.addEventListener('selectionchange', this.onSelection);
            this.observer.observe(this.field, { attributes: true, childList: true, subtree: true, characterData: true });
            this.sync();
        }

        disconnectedCallback() {
            document.removeEventListener('selectionchange', this.onSelection);
            this.observer.disconnect();
        }

        listen() {
            this.editor.addEventListener('focus', () => {
                document.execCommand('defaultParagraphSeparator', false, 'p');
                document.execCommand('styleWithCSS', false, false);
            });
            this.editor.addEventListener('input', () => this.write());
            this.editor.addEventListener('paste', (event) => this.paste(event));
            // A dropped picture or page fragment would show here but never be saved.
            this.editor.addEventListener('drop', (event) => event.preventDefault());

            this.buttons.forEach((button) => {
                // The text keeps its selection while a button is pressed.
                button.addEventListener('mousedown', (event) => event.preventDefault());
                button.addEventListener('click', () => this.format(button.dataset.richCommand));
            });

            // The label points at the hidden textarea, which cannot take the focus.
            Array.from(this.field.labels || []).forEach((label) => {
                label.addEventListener('click', () => this.editor.focus());
            });
        }

        /** The textarea's text as the server drew it; Livewire sets the same value itself. */
        load() {
            this.loaded = this.field.defaultValue;
            this.editor.innerHTML = clean.fromHtml(this.loaded) || BLANK;
            this.markBlank();
        }

        /**
         * Livewire redrew the textarea. Its text is taken only while nothing has
         * been typed: afterwards the editor is ahead of any answer on its way.
         */
        sync() {
            if (!this.touched && this.field.defaultValue !== this.loaded) {
                this.load();
            }

            var invalid = this.field.classList.contains('is-invalid');

            this.editor.classList.toggle('is-invalid', invalid);
            this.editor.setAttribute('aria-invalid', invalid ? 'true' : 'false');
        }

        write() {
            this.touched = true;
            this.field.value = clean.fromElement(this.editor);
            this.field.dispatchEvent(new Event('input', { bubbles: true }));
            this.markBlank();
        }

        markBlank() {
            this.editor.classList.toggle('is-blank',
                this.editor.textContent.trim() === '' && !this.editor.querySelector('li, h3'));
        }

        paste(event) {
            event.preventDefault();

            var html = clean.fromClipboard(event.clipboardData);

            if (html !== '') {
                document.execCommand('insertHTML', false, html);
                this.write();
            }
        }

        format(command) {
            this.restoreSelection();

            if (command === 'heading') {
                document.execCommand('formatBlock', false, this.inHeading() ? '<p>' : '<h3>');
            } else {
                document.execCommand(command, false, null);
            }

            this.write();
            this.readSelection();
        }

        /** Remembers the place in the text and shows on the buttons what applies there. */
        readSelection() {
            var selection = document.getSelection();

            if (!selection.rangeCount || !this.editor.contains(selection.anchorNode)) {
                return;
            }

            this.range = selection.getRangeAt(0).cloneRange();
            this.buttons.forEach((button) => {
                var command = button.dataset.richCommand;
                var on = command === 'heading' ? this.inHeading() : document.queryCommandState(command);

                button.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
        }

        /** A button reached with the keyboard has taken the focus from the text. */
        restoreSelection() {
            var range = this.range;

            this.editor.focus();

            if (range && this.editor.contains(range.startContainer)) {
                var selection = document.getSelection();

                selection.removeAllRanges();
                selection.addRange(range);
            }
        }

        inHeading() {
            var node = document.getSelection().anchorNode;
            var element = node && (node.nodeType === 1 ? node : node.parentElement);
            var heading = element && element.closest('h3');

            return Boolean(heading && this.editor.contains(heading));
        }
    }

    window.customElements.define('zo-rich-text', RichText);
})();
