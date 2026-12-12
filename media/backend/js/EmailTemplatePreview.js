/**
 * The preview in the edit form of an email template (admin/tmpl/emailtemplate/default.php).
 *
 * It posts the form as it is typed - with its token field, without its task field - to the task
 * address of the card (data-url: task=emailtemplate.preview of the template) and shows the answer:
 * the HTML of the mail in a sandboxed iframe at the width of a desktop or a phone, the text part,
 * the subject, and the error of the template engine if there is one. Nothing has to be saved to
 * see a change. The body is the text of the editor of the platform where one runs on it
 * (backendHost().editorValue()), else the text area.
 *
 * "Send test mail" and "Load Default" leave the page. With changes which are not saved yet they
 * ask first (data-eg-unsaved-testmail / -default on the form): the test mail is the saved
 * template, and Load Default replaces the subject and the body. Send test mail is a link (Joomla)
 * or a task of the toolbar (WordPress), which reaches the script through the backend host. Mail
 * and language do not count for Load Default - it loads the default of the ones chosen in the
 * form, which travel along. See documentation_internal/concepts/mails.md, "The back end".
 */
import { backendHost } from './BackendHost.js';

/** The id of the text area of the body, on which the editor of a platform runs. */
const BODY = 'jform_body';

/** The task of Send test mail. */
export const TEST_MAIL = 'emailtemplate.sendtestmail';

/**
 * The value of a field of the form. The body can be a plain text area or an editor of the
 * platform, which keeps its content to itself until the form is posted: it is asked first.
 *
 * @param {HTMLFormElement} form
 * @param {string} name like 'key' for jform[key]
 * @returns {string}
 */
export function fieldValue(form, name) {
    if (name === 'body') {
        const value = backendHost().editorValue(BODY);
        if (value !== null && value !== undefined) {
            return value;
        }
    }

    const field = form.querySelector('[name="jform[' + name + ']"]');

    return field ? field.value : '';
}

/**
 * What the preview posts: the fields of the form with its token field and the body of the editor,
 * without the task field - the task of the form would win over the one of the address.
 *
 * @param {HTMLFormElement} form
 * @returns {FormData}
 */
export function previewData(form) {
    const data = new FormData(form);
    data.delete('task');
    data.set('jform[body]', fieldValue(form, 'body'));

    return data;
}

/**
 * What the form holds, field by field: the body as its editor has it, line ends as a text area
 * reports them. Given the snapshot of before, it leaves out the ignored fields of that one.
 *
 * @param {HTMLFormElement|Object<string, string>} source the form, or an earlier snapshot
 * @param {string[]} [ignored] names like 'key' for jform[key]
 * @returns {Object<string, string>|string} a snapshot, or with ignored fields its comparable text
 */
export function snapshot(source, ignored) {
    let fields = source;

    if (source instanceof HTMLFormElement) {
        fields = {};
        new FormData(source).forEach((value, name) => {
            if (typeof value === 'string' && name.indexOf('jform[') === 0) {
                fields[name] = name in fields ? fields[name] + '\n' + value : value;
            }
        });
        fields['jform[body]'] = fieldValue(source, 'body');
        Object.keys(fields).forEach((name) => {
            fields[name] = String(fields[name]).replace(/\r\n?/g, '\n');
        });
    }

    if (ignored === undefined) {
        return fields;
    }

    const names = Object.keys(fields).filter((name) => ignored.indexOf(name.slice(6, -1)) === -1).sort();

    return JSON.stringify(names.map((name) => [name, fields[name]]));
}

/**
 * Whether a step which drops the changes may go on: without changes, or when the user says so.
 *
 * @param {string|undefined} question
 * @param {function(): boolean} isChanged
 * @returns {boolean}
 */
function mayLeave(question, isChanged) {
    return !question || !isChanged() || window.confirm(question);
}

/**
 * The reference lists the placeholders of every mail purpose; the one of the chosen purpose is shown.
 *
 * @param {HTMLFormElement} form
 */
export function showPlaceholders(form) {
    const key = fieldValue(form, 'key');

    document.querySelectorAll('[data-eg-mailplaceholders]').forEach((table) => {
        table.hidden = table.dataset.egMailplaceholders !== key;
    });
}

/**
 * Send test mail asks first while the form has changes: the link of Joomla, and the task of the
 * toolbar of WordPress through the backend host - a task the handler answers with true is not run.
 *
 * @param {HTMLFormElement} form
 * @param {function(): boolean} isChanged
 */
export function askBeforeTheTestMail(form, isChanged) {
    const question = form.dataset.egUnsavedTestmail;

    document.querySelectorAll('a[href*="task=' + TEST_MAIL + '"]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (!mayLeave(question, isChanged)) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        }, true);
    });

    backendHost().onTask((task) => task === TEST_MAIL && !mayLeave(question, isChanged));
}

/**
 * "Load Default" is a link of the toolbar and knows nothing about the form. The default which is
 * wanted is the one of the purpose and the language on the screen, so they travel along.
 *
 * @param {HTMLFormElement} form
 * @param {function(): boolean} isChanged
 * @param {function(string): void} open how an address is opened
 */
export function addFormStateToLoadDefault(form, isChanged, open = (address) => { window.location.href = address; }) {
    document.querySelectorAll('a[href*="loaddefault=true"], button[onclick*="loaddefault=true"]').forEach((link) => {
        link.addEventListener('click', (event) => {
            const href = link.getAttribute('href') || (link.getAttribute('onclick').match(/'([^']*loaddefault=true[^']*)'/) || [])[1];

            if (!href) {
                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();

            if (!mayLeave(form.dataset.egUnsavedDefault, isChanged)) {
                return;
            }

            const url = new URL(href, window.location.href);
            url.searchParams.set('defaultkey', fieldValue(form, 'key'));
            url.searchParams.set('defaultlanguage', fieldValue(form, 'language'));
            open(url.toString());
        }, true);
    });
}

/**
 * Starts the preview of a card [data-eg-mailpreview] in its form.
 *
 * @param {HTMLElement} container
 * @param {function(string): void} [open] how Load Default opens its address
 * @returns {{refresh: function(): Promise<void>}|null}
 */
export function init(container, open = undefined) {
    const form = container.closest('form');
    if (!form) {
        return null;
    }
    const stage = container.querySelector('[data-eg-mailpreview-stage]');
    const frame = container.querySelector('[data-eg-mailpreview-frame]');
    const text = container.querySelector('[data-eg-mailpreview-text]');
    const subject = container.querySelector('[data-eg-mailpreview-subject]');
    const error = container.querySelector('[data-eg-mailpreview-error]');
    const errorMessage = container.querySelector('[data-eg-mailpreview-error-message]');
    const noFrame = container.querySelector('[data-eg-mailpreview-noframe]');
    const modeButtons = container.querySelectorAll('[data-eg-mailpreview-mode]');

    let latestRequest = 0;

    // The iframe has no scripts, so it cannot tell its height. It shares the origin, so we can look.
    function fitFrame() {
        const doc = frame.contentDocument;

        if (doc && doc.documentElement) {
            frame.style.height = '0px';
            frame.style.height = (doc.documentElement.scrollHeight + 2) + 'px';
        }
    }

    frame.addEventListener('load', () => {
        fitFrame();
        // images arrive later and change the height
        const doc = frame.contentDocument;
        if (doc) {
            doc.querySelectorAll('img').forEach((image) => image.addEventListener('load', fitFrame));
        }
    });

    function showError(message) {
        errorMessage.textContent = ' ' + message;
        error.hidden = false;
    }

    function refresh() {
        const request = ++latestRequest;

        stage.classList.add('is-loading');

        return fetch(container.dataset.url, {
            method: 'POST',
            body: previewData(form),
            credentials: 'same-origin',
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        })
            .then((response) => response.json())
            .then((preview) => {
                // an older answer must not overwrite a newer one
                if (request !== latestRequest) {
                    return;
                }

                error.hidden = true;

                if (preview.error) {
                    showError(preview.error);
                    return;
                }

                subject.textContent = preview.subject;
                text.textContent = preview.text;
                noFrame.hidden = preview.frame !== false;
                frame.srcdoc = preview.html;
            })
            .catch(() => {
                if (request === latestRequest) {
                    showError(container.dataset.messageFailed);
                }
            })
            .finally(() => {
                if (request === latestRequest) {
                    stage.classList.remove('is-loading');
                }
            });
    }

    function setMode(mode) {
        stage.dataset.mode = mode;
        frame.hidden = mode === 'text';
        text.hidden = mode !== 'text';

        modeButtons.forEach((button) => {
            const active = button.dataset.egMailpreviewMode === mode;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        // the width changes the height
        window.setTimeout(fitFrame, 250);
    }

    modeButtons.forEach((button) => button.addEventListener('click', () => setMode(button.dataset.egMailpreviewMode)));
    container.querySelector('[data-eg-mailpreview-refresh]').addEventListener('click', refresh);

    // Purpose and language pick another mail and another default, that is worth a request of
    // its own. Subject and body wait for the button - rendering while somebody types an {if}
    // would mostly show errors.
    ['key', 'language'].forEach((name) => {
        const field = form.querySelector('[name="jform[' + name + ']"]');

        if (field) {
            field.addEventListener('change', () => {
                refresh();
                showPlaceholders(form);
            });
        }
    });

    window.addEventListener('resize', fitFrame);

    const saved = snapshot(form);
    const isChanged = (ignored) => snapshot(form, ignored) !== snapshot(saved, ignored);

    askBeforeTheTestMail(form, () => isChanged([]));
    addFormStateToLoadDefault(form, () => isChanged(['key', 'language']), open);
    showPlaceholders(form);
    refresh();

    return { refresh };
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-eg-mailpreview]').forEach((container) => init(container));
}, {once: true});
