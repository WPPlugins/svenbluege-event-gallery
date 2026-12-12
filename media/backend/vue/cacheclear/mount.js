import { createApp } from 'vue';
import Cacheclear from './Cacheclear.vue';

/**
 * The chunk of the cache clearing (index.js loads it on a page with #cacheclear).
 *
 * @param {Element[]} nodes the #cacheclear of the page
 */
export function mount(nodes) {
    const rootElement = nodes[0];
    createApp(Cacheclear, {
        cacheClearUrl: rootElement.getAttribute('data-cache-clear-url'),
        // no decodeURI here: the attribute is only htmlspecialchars'd,
        // and decodeURI threw a URIError on a folder name holding a %
        elementsJson: rootElement.getAttribute('data-elements-json'),
        groupsJson: rootElement.getAttribute('data-groups-json'),
        csrfToken: rootElement.getAttribute('data-csrf-token'),
        // the header the token travels in; an older template names none
        tokenHeader: rootElement.getAttribute('data-token-header') || '',
        i18n: JSON.parse(rootElement.getAttribute('data-i18n')),
    }).mount(rootElement);
}
