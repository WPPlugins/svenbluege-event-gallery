/**
 * A button which copies the text of another element, the list for the photo lab of the order page:
 *
 *   <button data-eg-copy-target="<id of the element>" data-eg-copy-done="Copied">Copy</button>
 *
 * After copying the button says so for two seconds, and a status element next to it tells a
 * screen reader. The clipboard API only exists on https and localhost; elsewhere the copy command
 * of the document copies. When both fail, the text is selected instead, ready for Ctrl+C.
 */
export default class CopyText {

    /**
     * @param {Document|HTMLElement} root
     */
    static init(root = document) {
        root.addEventListener('click', event => {
            const button = event.target.closest ? event.target.closest('[data-eg-copy-target]') : null;
            if (button) {
                event.preventDefault();
                CopyText.copy(button);
            }
        });
    }

    /**
     * @param {HTMLElement} button
     * @returns {Promise<boolean>} whether the text went to the clipboard
     */
    static copy(button) {
        const target = document.getElementById(button.getAttribute('data-eg-copy-target'));
        if (target === null) {
            return Promise.resolve(false);
        }

        const text = target.textContent;
        const api = navigator.clipboard && typeof navigator.clipboard.writeText === 'function'
            ? navigator.clipboard.writeText(text)
            : Promise.reject(new Error('no clipboard API'));

        return api
            .then(() => true, () => CopyText.command(text))
            .then(copied => {
                if (copied) {
                    CopyText.confirm(button);
                } else {
                    CopyText.select(target);
                }
                return copied;
            });
    }

    /**
     * The copy command of the document, for a page over http without the clipboard API. It copies
     * the selection, so the text goes into a field of its own: the target can be hidden (the
     * text of the system check). The focus goes back to where it was.
     *
     * @param {string} text
     * @returns {boolean} whether the browser copied
     */
    static command(text) {
        const field = document.createElement('textarea');
        field.className = 'visually-hidden';
        field.setAttribute('readonly', '');
        field.value = text;
        document.body.appendChild(field);
        const previous = document.activeElement;
        field.focus({preventScroll: true});
        field.select();
        let copied = false;
        try {
            copied = document.execCommand('copy');
        } catch (e) {
            copied = false;
        }
        field.remove();
        if (previous && typeof previous.focus === 'function') {
            previous.focus({preventScroll: true});
        }
        return copied;
    }

    static confirm(button) {
        const done = button.getAttribute('data-eg-copy-done');

        let status = button.nextElementSibling;
        if (status === null || !status.hasAttribute('data-eg-copy-status')) {
            status = document.createElement('span');
            status.className = 'visually-hidden';
            status.setAttribute('role', 'status');
            status.setAttribute('data-eg-copy-status', '');
            button.after(status);
        }
        status.textContent = done;

        if (!button.hasAttribute('data-eg-copy-label')) {
            button.setAttribute('data-eg-copy-label', button.innerHTML);
        }
        button.textContent = done;

        window.setTimeout(() => {
            button.innerHTML = button.getAttribute('data-eg-copy-label');
            button.removeAttribute('data-eg-copy-label');
            status.textContent = '';
        }, 2000);
    }

    static select(target) {
        const range = document.createRange();
        range.selectNodeContents(target);
        const selection = window.getSelection();
        selection.removeAllRanges();
        selection.addRange(range);
    }
}

document.addEventListener('DOMContentLoaded', () => CopyText.init());
