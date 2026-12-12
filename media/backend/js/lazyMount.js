import { loadChunk } from '../../common/js/chunks.js';

/**
 * Starts a part of the backend only on a page which holds it: once the page is parsed, it looks
 * for the elements; only when there is one, it loads the chunk of the part and calls its
 * mount() with every element (architecture/frontend.md, "Chunks"). The Vue apps are such parts:
 * Vue and the components of an app reach the browser only on the screen which shows the app.
 *
 * @param {string} selector the elements the part starts on
 * @param {function(): Promise<{mount: function(Element[]): *}>} load the import() of the module
 *        which starts the part, written by the caller, so that webpack sees it
 * @param {Document} [doc]
 * @return {Promise<*>} what mount() returns; null on a page without the elements, or when the
 *         chunk does not load
 */
export function mountWhenPresent(selector, load, doc = document) {
    return whenParsed(doc).then(() => {
        const nodes = Array.from(doc.querySelectorAll(selector));
        if (nodes.length === 0) {
            return null;
        }
        return loadChunk(load).then((module) => module.mount(nodes));
    }).catch((error) => {
        console.error('Event Gallery could not start ' + selector, error);
        return null;
    });
}

/**
 * @param {Document} doc
 * @return {Promise<void>} resolved at DOMContentLoaded, or now for a page which is parsed
 */
function whenParsed(doc) {
    if (doc.readyState !== 'loading') {
        return Promise.resolve();
    }
    return new Promise((resolve) => doc.addEventListener('DOMContentLoaded', () => resolve(), { once: true }));
}
