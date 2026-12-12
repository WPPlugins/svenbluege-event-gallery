/**
 * The props of Uploader.vue, read off the `data-*` attributes of `#uploader`.
 *
 * The PHP template prints everything the screen has to know as attributes of
 * one element, so this is the one place which turns strings into numbers, lists
 * and objects. Every attribute may be missing - the site client prints fewer
 * than the administrator - and a missing or broken one gets a default the
 * screen can live with instead of a screen which does not start.
 */

const GOOGLE_PICKER_URLS = {
    googlePickerUrlManageAccounts: 'manage-accounts',
    googlePickerUrlGetAccounts: 'get-accounts',
    googlePickerUrlNewSession: 'new-session',
    googlePickerUrlGetSession: 'get-session',
    googlePickerUrlGetImages: 'get-images',
    googlePickerUrlGetImage: 'get-image',
};

/**
 * @param {Element} element
 * @param {string} name
 * @return {string} '' for a missing attribute
 */
function textOf(element, name) {
    const value = element.getAttribute(name);

    return typeof value === 'string' ? value : '';
}

/**
 * PHP answers 0 (or -1, or nothing) for a server without a limit, and the
 * queue reads everything which is not a positive number as "no limit".
 *
 * @param {string|null} value
 * @return {number} bytes, 0 for no limit
 */
function limitOf(value) {
    const limit = Number(value);

    return limit > 0 ? limit : 0;
}

/**
 * @param {string|null} value
 * @return {*} the parsed JSON, or null when there is none or it is broken
 */
function jsonOf(value) {
    try {
        return JSON.parse(value);
    } catch (ignored) {
        // no attribute at all, or a value somebody edited by hand
        return null;
    }
}

/**
 * The list the queue checks the extension of a file against. Anything which is
 * not a list means no check on this side - the server checks anyway.
 *
 * @param {string|null} value
 * @return {string[]} lower case, without the dot
 */
function extensionsOf(value) {
    const parsed = jsonOf(value);

    if (!Array.isArray(parsed)) {
        return [];
    }

    return parsed
        .map((one) => String(one).replace(/^\./, '').toLowerCase())
        .filter((one) => one !== '');
}

/**
 * The addresses of the Google picker, or null when the page prints none: the
 * Google tab is only there when this is an object.
 *
 * @param {Element} element
 * @return {Object|null}
 */
function googlePickerUrlsOf(element) {
    if (element.getAttribute('data-google-picker-url-get-accounts') === null) {
        return null;
    }

    const urls = {};

    Object.keys(GOOGLE_PICKER_URLS).forEach((name) => {
        urls[name] = textOf(element, 'data-google-picker-url-' + GOOGLE_PICKER_URLS[name]);
    });

    return urls;
}

/**
 * @param {string|null} value
 * @return {Object} the texts of the page, {} when they can not be read
 */
function i18nOf(value) {
    const parsed = jsonOf(value);

    return parsed !== null && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : {};
}

/**
 * @param {Element} element the `#uploader` element of the page
 * @return {Object} the props of Uploader.vue
 */
export function propsFrom(element) {
    const maxImageSize = parseInt(element.getAttribute('data-max-image-size'), 10);

    return {
        client: element.getAttribute('data-client') === 'site' ? 'site' : 'administrator',
        uploadUrl: textOf(element, 'data-upload-url'),
        existsUrl: textOf(element, 'data-exists-url'),
        csrfToken: textOf(element, 'data-csrf-token'),
        // the header the token travels in; '' for the body field of an older template
        tokenHeader: textOf(element, 'data-token-header'),
        accept: textOf(element, 'data-accept'),
        eventName: textOf(element, 'data-event-name'),
        doneUrl: textOf(element, 'data-done-url'),
        searchIndexUrl: textOf(element, 'data-search-index-url'),
        locale: textOf(element, 'data-locale'),
        maxFileSize: limitOf(element.getAttribute('data-max-file-size')),
        maxImageSize: Number.isNaN(maxImageSize) ? 0 : maxImageSize,
        allowedExtensions: extensionsOf(element.getAttribute('data-allowed-extensions')),
        initDoResize: element.getAttribute('data-do-resize') === 'true',
        googlePickerUrls: googlePickerUrlsOf(element),
        i18n: i18nOf(element.getAttribute('data-i18n')),
    };
}
