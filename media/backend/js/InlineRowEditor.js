import { backendHost } from './BackendHost.js';

/**
 * The editor row of a backend list, shared by the quick status change of the order list
 * (OrderQuickEdit.js) and the inline editor of the image list (FileList.js).
 *
 * A button of a row - `aria-controls` names the editor row, `aria-expanded` says whether it is open -
 * inserts a row below it with one cell over all columns and loads a form into that cell; the focus
 * goes to the first field. Only one editor row is open at a time, because the fields of the forms
 * have fixed ids. Closing removes the row, sets `aria-expanded` back and can give the focus back to
 * the button. A save posts the fields and hands the parsed answer to the list, which knows what the
 * answer means; the messages of a save come as data and go to the backend host (tell()), which
 * shows them where the platform shows its messages.
 *
 * The token: a save posts the field of the form token the editor names (Joomla's); where the page
 * names a header for the token instead (the wrapper of a screen of the WordPress plugin,
 * `data-eg-token-header` and `data-eg-token`, as MissingThumbnails.js reads it), the load and the
 * save send it in that header.
 *
 * The list names the attribute which marks its editor row and the class of that row, and it passes
 * its texts, so the markup of both lists stays as it is.
 */
export default class InlineRowEditor {

    /**
     * Opens the editor row below the row of the button, or closes it when it is open.
     *
     * @param {HTMLElement} button
     * @param {object} options
     * @param {string} options.url where the form is loaded from
     * @param {string} options.attribute the attribute which marks the editor row
     * @param {string} options.className the class of the editor row
     * @param {string} options.loading the text while the form loads
     * @param {string} options.error the text when the form does not load
     * @param {function(HTMLElement): void} [options.loaded] runs after the form is in the row
     * @returns {Promise<void>}
     */
    static toggle(button, options) {
        const row = button.closest('tr');
        const next = row.nextElementSibling;

        if (next && next.hasAttribute(options.attribute)) {
            InlineRowEditor.close(next, true);
            return Promise.resolve();
        }

        InlineRowEditor.closeAll(options.attribute);

        const panel = document.createElement('tr');
        panel.id = button.getAttribute('aria-controls');
        panel.className = options.className;
        panel.setAttribute(options.attribute, '');

        const cell = document.createElement('td');
        cell.colSpan = row.children.length;
        cell.textContent = options.loading;
        panel.appendChild(cell);

        row.after(panel);
        button.setAttribute('aria-expanded', 'true');

        const headers = InlineRowEditor.tokenHeaders(button);
        const request = Object.keys(headers).length > 0 ? {credentials: 'same-origin', headers: headers} : {credentials: 'same-origin'};

        return InlineRowEditor.fetchText(options.url, request)
            .then(html => InlineRowEditor.fill(panel, InlineRowEditor.body(html), options.loaded))
            .catch(() => InlineRowEditor.showError(cell, options.error));
    }

    /**
     * Puts a form into the editor row and moves the focus to its first field. A field which is only
     * visually hidden (the input of another language, tabindex -1) is skipped.
     *
     * @param {HTMLElement} panel the editor row
     * @param {string} html
     * @param {function(HTMLElement): void} [loaded]
     */
    static fill(panel, html, loaded) {
        panel.firstElementChild.innerHTML = html;
        if (loaded) {
            loaded(panel);
        }

        const first = panel.querySelector('input:not([type="hidden"]):not([tabindex="-1"]), textarea:not([tabindex="-1"]), select');
        if (first) {
            first.focus();
        }
    }

    /**
     * The named fields of an editor as a form posts them: a radio or a check box only when it is
     * checked, a disabled field not at all (the switches of a state a user may not change).
     *
     * @param {HTMLElement} editor
     * @returns {URLSearchParams}
     */
    static collect(editor) {
        const data = new URLSearchParams();
        editor.querySelectorAll('input[name], select[name], textarea[name]').forEach(field => {
            if (field.disabled || ((field.type === 'radio' || field.type === 'checkbox') && !field.checked)) {
                return;
            }
            data.append(field.name, field.value);
        });
        return data;
    }

    /**
     * Posts the fields of an editor. The editor sits inside the form of the list, so it carries no
     * field task, no token and no tmpl - they would go along with every task of the list: they are
     * added here.
     *
     * @param {HTMLElement} editor the element with data-action, the address to post to
     * @param {URLSearchParams} data the fields
     * @param {string} task
     * @param {string|null} token the name of the form token
     * @returns {Promise<Document>} the answer
     */
    static post(editor, data, task, token) {
        data.append('task', task);
        data.append('tmpl', 'component');
        if (token) {
            data.append(token, '1');
        }

        return InlineRowEditor.fetchText(editor.getAttribute('data-action'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/x-www-form-urlencoded', ...InlineRowEditor.tokenHeaders(editor)},
            body: data.toString(),
        }).then(html => new DOMParser().parseFromString(html, 'text/html'));
    }

    /**
     * The header of the token which the page names around an element (`data-eg-token-header`,
     * `data-eg-token`); none where the page names none - Joomla takes its token as a field.
     *
     * @param {Element} element
     * @returns {Object<string, string>}
     */
    static tokenHeaders(element) {
        const page = element && element.closest ? element.closest('[data-eg-token-header]') : null;
        const header = page ? page.getAttribute('data-eg-token-header') || '' : '';
        const token = page ? page.getAttribute('data-eg-token') || '' : '';

        return header && token ? {[header]: token} : {};
    }

    /**
     * @param {string} url
     * @param {object} options of fetch()
     * @returns {Promise<string>} the text of the answer; a status other than 2xx rejects
     */
    static fetchText(url, options) {
        return fetch(url, options).then(response => {
            if (!response.ok) {
                throw new Error(String(response.status));
            }
            return response.text();
        });
    }

    /**
     * @param {HTMLElement|null} panel
     * @param {boolean} focusButton give the focus back to the button of the row
     */
    static close(panel, focusButton) {
        if (!panel) {
            return;
        }

        const button = document.querySelector('[aria-controls="' + panel.id + '"]');
        panel.remove();

        if (button) {
            button.setAttribute('aria-expanded', 'false');
            if (focusButton) {
                button.focus();
            }
        }
    }

    /**
     * @param {string} attribute the attribute which marks the editor rows
     */
    static closeAll(attribute) {
        document.querySelectorAll('[' + attribute + ']').forEach(panel => InlineRowEditor.close(panel, false));
    }

    /**
     * The messages of a save go to the backend host, which shows them where the platform shows its
     * messages (on Joomla in the place of the ones shown), without moving the page: the row the
     * user edits stays in view. The answer carries them as data,
     * `{"success": ["Item saved."], "warning": [...]}`, because a fragment runs no script.
     *
     * @param {Document} answer
     * @param {string} attribute the attribute which holds the messages
     */
    static showMessages(answer, attribute) {
        const holder = answer.querySelector('[' + attribute + ']');
        if (holder === null) {
            return;
        }

        let messages;
        try {
            messages = JSON.parse(holder.getAttribute(attribute));
        } catch (e) {
            return;
        }

        if (!messages || Object.keys(messages).length === 0) {
            return;
        }

        // the row the user edits stays in view: the messages do not pull the page up to them
        backendHost().tell(messages, { keepView: true });
    }

    /**
     * @param {HTMLElement} element
     * @param {string} text
     * @param {boolean} [keep] put the message above what the element shows instead of replacing it
     */
    static showError(element, text, keep = false) {
        const message = document.createElement('div');
        message.className = 'alert alert-danger';
        message.setAttribute('role', 'alert');
        message.textContent = text;

        if (!keep) {
            element.textContent = '';
        }
        element.prepend(message);
    }

    /**
     * The raw view answers with a fragment; should a whole page come back, its body counts.
     *
     * @param {string} html
     * @returns {string}
     */
    static body(html) {
        if (!/<body[\s>]/i.test(html)) {
            return html;
        }
        return new DOMParser().parseFromString(html, 'text/html').body.innerHTML;
    }
}
