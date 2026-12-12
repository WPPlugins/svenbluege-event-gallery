import { sprintf } from './Sprintf.js';

/**
 * The warning about missing thumbnails on the overview page and the event list.
 *
 * Counting them walks every folder, so the page asks for the number after it was
 * rendered. The template marks the warning with the URL to ask:
 *
 *   <div class="alert" hidden data-eg-missing-thumbnails-url="...">...</div>
 *   <span data-eg-missing-thumbnails-count>loading...</span>  (optional)
 *
 * The event list also has a badge per event, which shows how many images of that
 * event have no thumbnails (the answer counts them per folder in perFolder):
 *
 *   <span class="badge" hidden data-eg-missing-thumbnails-folder="<folder>"
 *         data-eg-missing-thumbnails-text="%d without thumbnails"></span>
 *
 * The URL comes from the server: on Joomla it carries the form token. On WordPress it is a route
 * of the REST API, and the wrapper of the screen names the header and the token the route reads:
 *
 *   <div data-eg-token-header="X-WP-Nonce" data-eg-token="...">
 */
export default class MissingThumbnails {

    /**
     * @param {ParentNode} root
     * @returns {Promise<void[]>}
     */
    static init(root = document) {
        const alerts = Array.from(root.querySelectorAll('[data-eg-missing-thumbnails-url]'));

        return Promise.all(alerts.map(alert => MissingThumbnails.update(alert, root)));
    }

    /**
     * The headers of the request: the token in the header the page names, none without one.
     *
     * @param {Element} alert
     * @returns {Object<string, string>}
     */
    static headersOf(alert) {
        const page = alert.closest('[data-eg-token-header]');
        const header = page ? page.getAttribute('data-eg-token-header') || '' : '';
        const token = page ? page.getAttribute('data-eg-token') || '' : '';

        return header && token ? { [header]: token } : {};
    }

    static update(alert, root) {
        return fetch(alert.getAttribute('data-eg-missing-thumbnails-url'), { headers: MissingThumbnails.headersOf(alert), credentials: 'same-origin' })
            .then(response => response.json())
            .then(data => {
                const count = parseInt(data.numberOfMissingThumbnails, 10);

                if (isNaN(count)) {
                    return;
                }

                root.querySelectorAll('[data-eg-missing-thumbnails-count]').forEach(element => {
                    element.textContent = String(count);
                });

                alert.hidden = count === 0;

                MissingThumbnails.updateBadges(root, data.perFolder || {});
            })
            // a refused or broken answer leaves the page as it is: no number, no warning
            .catch(() => {});
    }

    /**
     * @param {ParentNode} root
     * @param {Object<string, number>} perFolder folder => images without thumbnails
     */
    static updateBadges(root, perFolder) {
        root.querySelectorAll('[data-eg-missing-thumbnails-folder]').forEach(badge => {
            const folder = badge.getAttribute('data-eg-missing-thumbnails-folder');
            const missing = Object.prototype.hasOwnProperty.call(perFolder, folder) ? parseInt(perFolder[folder], 10) : 0;

            if (isNaN(missing) || missing <= 0) {
                badge.hidden = true;
                return;
            }

            const text = badge.getAttribute('data-eg-missing-thumbnails-text') || '%d';
            badge.textContent = sprintf(text, missing);
            badge.hidden = false;
        });
    }
}

document.addEventListener('DOMContentLoaded', () => MissingThumbnails.init());
