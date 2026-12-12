/**
 * Remembers in the browser (local storage) whether a <details> element was open:
 *
 *   <details data-eg-remember-open="<storage key>">...</details>
 *
 * The technical details of the order page are closed by default; a site owner who needs them for
 * every order opens them once and finds them open on the next order. Storage can be refused (a
 * private window, blocked site data) - the element then opens as its markup says.
 */
export default class DetailsMemory {

    /**
     * @param {ParentNode} root
     */
    static init(root = document) {
        root.querySelectorAll('details[data-eg-remember-open]').forEach(details => {
            const key = details.getAttribute('data-eg-remember-open');

            if (DetailsMemory.read(key) === 'open') {
                details.open = true;
            }

            details.addEventListener('toggle', () => DetailsMemory.write(key, details.open ? 'open' : 'closed'));
        });
    }

    static read(key) {
        try {
            return window.localStorage.getItem(key);
        } catch (e) {
            return null;
        }
    }

    static write(key, value) {
        try {
            window.localStorage.setItem(key, value);
        } catch (e) {
            // not remembered, nothing else changes
        }
    }
}

document.addEventListener('DOMContentLoaded', () => DetailsMemory.init());
