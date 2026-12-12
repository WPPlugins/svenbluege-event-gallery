import { sprintf } from '../../js/Sprintf.js';
import { formatBytes } from './uploadRules';

/**
 * The sentences of the upload screen which are made of numbers and codes:
 * what a row has to say when the queue turned a file away or a request did
 * not store it, what was added with a selection, and how a run ended.
 *
 * They are functions of their arguments only, so the table of codes can be
 * tested without a mount, and the screen and the panel say the same thing in
 * the same words - the live region reads the summary the panel shows.
 */

const PREFIX = 'COM_EVENTGALLERY_EVENT_UPLOAD_';

const text = (i18n, key, ...values) => sprintf(i18n[PREFIX + key], ...values);

/**
 * The `describe(code, params)` of useUploadQueue(): every code the queue emits
 * becomes a sentence in the language of the page.
 *
 * The server's own sentence wins whenever an answer has one, so the `error-*`
 * sentences are only for answers without one: a lost connection, an error page,
 * a proxy. A code without a sentence here is handed back as it is, so that a
 * forgotten mapping shows up on the screen instead of an empty row.
 *
 * @param {{i18n: Object, client: string, locale: string}} page
 * @return {Function} (code, params) => string
 */
export function describer({ i18n, client, locale }) {
    // a publisher on the site can not change php.ini; the administrator can
    const advice = client === 'administrator' ? ' ' + text(i18n, 'LIMIT_SOURCE') : '';

    return (code, params) => {
        const values = params || {};

        switch (code) {
            case 'reject-type':
                return text(i18n, 'REJECT_TYPE', values.allowed);
            case 'reject-size':
                return text(i18n, 'REJECT_SIZE', values.name, formatBytes(values.size, locale), formatBytes(values.limit, locale)) + advice;
            case 'reject-folder':
                return text(i18n, 'REJECT_FOLDER');
            case 'reject-google-video':
                return text(i18n, 'GOOGLE_SKIPPED_VIDEO');
            case 'reject-google-type':
                return text(i18n, 'GOOGLE_SKIPPED_TYPE');
            case 'conflict':
                return text(i18n, 'CONFLICT_MESSAGE');
            case 'error-network':
                return text(i18n, 'ERROR_NETWORK');
            case 'error-session':
                return text(i18n, 'ERROR_SESSION');
            case 'error-size':
                return text(i18n, 'ERROR_REFUSED_SIZE') + advice;
            case 'error-server':
                // a 5xx error page without JSON is the case the task words this key for
                return text(i18n, 'ERROR_SERVER');
            case 'error-fetch':
                // the row's prepare() threw: Google Photos is the one source which fetches
                return text(i18n, 'GOOGLE_FETCH_FAILED');
            case 'error-refused':
            case 'error-unexpected':
                // an answer nobody planned: the status is the one clue there is
                return text(i18n, 'ERROR_UNEXPECTED', typeof values.status === 'number' ? values.status : '?');
            default:
                return code;
        }
    };
}

/**
 * One sentence per selection: what got into the list, what did not and what
 * was already waiting there. Open questions are not part of it - they are
 * announced when the server has answered.
 *
 * @param {Object} i18n
 * @param {{added: number, rejected: number, duplicates: number}} lastAdd
 * @return {string}
 */
export function addedSentence(i18n, { added, rejected, duplicates }) {
    let sentence = rejected > 0
        ? text(i18n, 'ADDED_WITH_REJECTED', added, rejected)
        : text(i18n, 'ADDED', added);

    if (duplicates > 0) {
        sentence += ' ' + text(i18n, 'ADDED_DUPLICATES', duplicates);
    }

    return sentence;
}

/**
 * How a run ended: the sentence of the summary box, and of the live region.
 *
 * @param {Object} i18n
 * @param {{uploaded: number, failed: number, cancelled: number, rejected: number, skipped: number, kind: string}} result
 * @param {string} eventName
 * @return {string}
 */
export function summarySentence(i18n, result, eventName) {
    const { uploaded, failed, cancelled, rejected, skipped, kind } = result;
    let sentence;

    if (kind === 'warning') {
        sentence = text(i18n, 'SUMMARY_WITH_FAILURES', uploaded, failed);
    } else if (kind === 'info') {
        sentence = text(i18n, 'SUMMARY_CANCELLED', uploaded, cancelled);
    } else {
        sentence = text(i18n, 'SUMMARY', uploaded, eventName);
    }

    if (skipped > 0) {
        sentence += ' ' + text(i18n, 'SUMMARY_SKIPPED', skipped);
    }
    if (rejected > 0) {
        sentence += ' ' + text(i18n, 'SUMMARY_REJECTED', rejected);
    }

    return sentence;
}
