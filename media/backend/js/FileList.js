import InlineRowEditor from './InlineRowEditor.js';
import RowDrag from './RowDrag.js';
import { backendHost } from './BackendHost.js';

/**
 * The image list of an event (admin/tmpl/files/default.php), on Joomla and in the WordPress
 * plugin: what it asks of the platform it asks the backend host (BackendHost.js).
 *
 * - The inline editor, on the editor row of InlineRowEditor.js like the quick status change of the
 *   order list (OrderQuickEdit.js): the pencil of a row opens a row below the image and loads the form
 *   (admin/tmpl/file/edit_modal.php) into it; the focus goes to the first field, Cancel, Escape
 *   or the pencil again close it and give the focus back to the pencil. Save posts the fields;
 *   the answer (content_modal.php) is the texts cell of the row and the messages of the save,
 *   which the backend host shows (tell()) - or, when the Position moved the image, the address of the
 *   list page which shows it now. After a failed save the answer is the form again with the
 *   reason, and the row stays open. Only one row is open at a time: the fields have fixed ids.
 *
 *     <button data-eg-file-edit="<url of the form>" aria-controls="eg-file-editor-12" aria-expanded="false">
 *     <div data-eg-file-quickedit-form data-action="<url to post to>" data-eg-file-token="<token>">
 *       fields, [data-eg-file-quickedit-save], [data-eg-file-quickedit-cancel]
 *     </div>
 *
 *   The editor sits inside the form of the list, so it has no field "task", no token and no
 *   "tmpl": the script adds them to the request.
 * - The handle ([data-eg-files-handle], shown while the list may be reordered) drags a row to
 *   another place of the page (RowDrag.js, shared with the event list); the drop posts
 *   files.moveto with the new position through the form of the list ([data-eg-files-position]).
 *   The arrows next to it are the keyboard's way.
 * - A thumbnail which does not load becomes the placeholder "No thumbnail yet" of the
 *   <template data-eg-files-nothumb>.
 * - The dialog "Number the images" ([data-eg-files-dialog-open] opens the <dialog> it names,
 *   [data-eg-files-dialog-close] closes it) and the text buttons [data-eg-files-task], which ask
 *   first when they carry data-eg-files-confirm and then submit their task with the list form.
 *
 * See documentation_internal/concepts/image-screens.md.
 */
export default class FileList {

    static ROW = 'data-eg-file-quickedit-row';

    /**
     * @param {Document|HTMLElement} root
     */
    static init(root = document) {
        const form = root.querySelector ? root.querySelector('[data-eg-files]') : null;
        if (!form || form.egFileList) {
            return;
        }
        form.egFileList = true;

        form.addEventListener('click', event => FileList.onClick(event, form));
        form.addEventListener('keydown', event => FileList.onKeydown(event));

        FileList.initDrag(form);
        FileList.initThumbnails(form);
    }

    static onClick(event, form) {
        const target = event.target;
        if (!target || !target.closest) {
            return null;
        }

        const edit = target.closest('[data-eg-file-edit]');
        if (edit) {
            event.preventDefault();
            return FileList.toggle(edit, form);
        }

        const save = target.closest('[data-eg-file-quickedit-save]');
        if (save) {
            event.preventDefault();
            return FileList.save(save.closest('[' + FileList.ROW + ']'), form);
        }

        const cancel = target.closest('[data-eg-file-quickedit-cancel]');
        if (cancel) {
            event.preventDefault();
            InlineRowEditor.close(cancel.closest('[' + FileList.ROW + ']'), true);
            return null;
        }

        const open = target.closest('[data-eg-files-dialog-open]');
        if (open) {
            event.preventDefault();
            FileList.openDialog(open);
            return null;
        }

        const close = target.closest('[data-eg-files-dialog-close]');
        if (close) {
            event.preventDefault();
            FileList.closeDialog(close.closest('dialog'));
            return null;
        }

        const task = target.closest('[data-eg-files-task]');
        if (task) {
            event.preventDefault();
            FileList.submitTask(task);
        }

        return null;
    }

    static onKeydown(event) {
        const target = event.target;
        if (!target || !target.closest) {
            return;
        }

        const panel = target.closest('[' + FileList.ROW + ']');
        if (!panel) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            InlineRowEditor.close(panel, true);
            return;
        }

        // Enter in a line of the editor would submit the form of the list (its search button):
        // it saves the editor instead
        if (event.key === 'Enter' && target.tagName === 'INPUT' && target.type !== 'radio' && target.type !== 'checkbox') {
            event.preventDefault();
            FileList.save(panel, panel.closest('[data-eg-files]'));
        }
    }

    /**
     * Opens the editor below an image, or closes it when it is open.
     *
     * @param {HTMLElement} button the pencil
     * @param {HTMLElement} form the form of the list
     * @returns {Promise<void>}
     */
    static toggle(button, form) {
        return InlineRowEditor.toggle(button, {
            url: button.getAttribute('data-eg-file-edit'),
            attribute: FileList.ROW,
            className: 'eg-files-quickedit-row',
            loading: form.getAttribute('data-eg-files-loading') || '',
            error: form.getAttribute('data-eg-files-error-load') || '',
            loaded: FileList.loaded,
        });
    }

    /**
     * Posts the fields of an open editor; the Position only when it was changed (the place an image
     * has needs no numbering).
     *
     * @param {HTMLElement} panel the row below the image
     * @param {HTMLElement} form the form of the list
     * @returns {Promise<void>}
     */
    static save(panel, form) {
        const editor = panel.querySelector('[data-eg-file-quickedit-form]');
        const data = InlineRowEditor.collect(editor);
        const position = editor.querySelector('[name="jform[position]"]');
        if (position && position.value === position.defaultValue) {
            data.delete('jform[position]');
        }

        return InlineRowEditor.post(editor, data, 'file.save', editor.getAttribute('data-eg-file-token'))
            .then(answer => {
                const moved = answer.querySelector('[data-eg-file-quickedit-moved]');
                if (moved) {
                    // the image stands on another place now, perhaps on another page
                    FileList.navigate(moved.getAttribute('data-eg-file-quickedit-moved'));
                    return;
                }

                const texts = answer.querySelector('[data-eg-file-quickedit-texts]');
                if (texts === null) {
                    // the save failed: the form again, with the reason
                    InlineRowEditor.fill(panel, answer.body.innerHTML, FileList.loaded);
                    return;
                }

                const row = panel.previousElementSibling;
                const cell = row ? row.querySelector('[data-eg-file-texts]') : null;
                if (cell) {
                    cell.innerHTML = texts.innerHTML;
                }
                InlineRowEditor.showMessages(answer, 'data-eg-file-quickedit-messages');
                InlineRowEditor.close(panel, true);
            })
            .catch(() => InlineRowEditor.showError(editor, form ? (form.getAttribute('data-eg-files-error-save') || '') : '', true));
    }

    /**
     * Lets the language switcher and the localizable fields wire the form which is now in the row
     * (LanguageSwitcher.js, LocalizableText.js listen to eventgallery.localizableContentLoaded).
     */
    static loaded() {
        document.dispatchEvent(new Event('eventgallery.localizableContentLoaded', {bubbles: true, cancelable: true}));
    }

    /**
     * @param {string} url
     */
    static navigate(url) {
        window.location.assign(url);
    }

    // ---------------------------------------------------------------------------------------
    // The dialog "Number the images" and the text buttons of the header card
    // ---------------------------------------------------------------------------------------

    static openDialog(opener) {
        const dialog = document.getElementById(opener.getAttribute('data-eg-files-dialog-open'));
        if (!dialog || typeof dialog.showModal !== 'function') {
            return;
        }
        dialog.egOpener = opener;
        dialog.showModal();
        const checked = dialog.querySelector('input:checked');
        if (checked) {
            checked.focus();
        }
    }

    static closeDialog(dialog) {
        if (!dialog) {
            return;
        }
        dialog.close();
        if (dialog.egOpener) {
            dialog.egOpener.focus();
        }
    }

    /**
     * Submits the task of a text button with the form of the list - after the question, when the
     * button asks one.
     *
     * @param {HTMLElement} button [data-eg-files-task]
     */
    static submitTask(button) {
        const question = button.getAttribute('data-eg-files-confirm');
        if (question && !window.confirm(question)) {
            return;
        }
        backendHost().submitTask(button.getAttribute('data-eg-files-task'));
    }

    // ---------------------------------------------------------------------------------------
    // The handle
    // ---------------------------------------------------------------------------------------

    /**
     * @param {HTMLElement} form the form of the list
     */
    static initDrag(form) {
        RowDrag.init(form.querySelector('#filesList tbody'), {
            row: 'tr[data-eg-file]',
            handle: '[data-eg-files-handle]',
            dragging: 'eg-list-row--dragging',
            onStart: () => InlineRowEditor.closeAll(FileList.ROW),
            onDrop: (row, position) => FileList.moveTo(form, row, position)
        });
    }

    /**
     * Moves an image to a position of the manual order: files.moveto with the row's check box.
     *
     * @param {HTMLElement} form the form of the list
     * @param {HTMLElement} row
     * @param {number} position
     */
    static moveTo(form, row, position) {
        const input = form.querySelector('[data-eg-files-position]');
        const box = row.querySelector('input[name="cid[]"]');
        if (!input || !box) {
            return;
        }
        input.value = String(position);
        backendHost().listItemTask(box.id, 'files.moveto');
    }

    // ---------------------------------------------------------------------------------------
    // Thumbnails which do not load
    // ---------------------------------------------------------------------------------------

    /**
     * @param {HTMLElement} form the form of the list
     */
    static initThumbnails(form) {
        form.addEventListener('error', event => {
            if (event.target && event.target.tagName === 'IMG') {
                FileList.replaceThumbnail(event.target, form);
            }
        }, true);

        // the images which failed before the script ran
        form.querySelectorAll('[data-eg-file-thumb] img').forEach(img => {
            if (img.complete && img.naturalWidth === 0 && img.getAttribute('src')) {
                FileList.replaceThumbnail(img, form);
            }
        });
    }

    /**
     * Puts the placeholder "No thumbnail yet" in place of the link of a thumbnail which does not
     * load: the larger view of such an image would not load either.
     *
     * @param {HTMLImageElement} img
     * @param {HTMLElement} form the form of the list
     */
    static replaceThumbnail(img, form) {
        const link = img.closest('[data-eg-file-thumb]');
        const template = form.querySelector('template[data-eg-files-nothumb]');
        if (!link || !template) {
            return;
        }
        link.replaceWith(template.content.cloneNode(true));
    }
}

document.addEventListener('DOMContentLoaded', () => FileList.init());
