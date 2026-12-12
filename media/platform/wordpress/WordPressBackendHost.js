/**
 * The backend host of the WordPress plugin (backend/js/BackendHost.js), and what Joomla's own
 * scripts do on a screen of the backend, for the markup the plugin prints with Joomla's classes
 * and hooks (architecture/wordpress-backend-view.md, "What a page loads"):
 *
 * - tell(): the messages as notices of WordPress in the place of the messages of the screen,
 *   [data-eg-messages];
 * - onTask(): the buttons of the toolbar ([data-eg-toolbar] [data-eg-task]) hand their task to the
 *   handlers of the core first; a task nobody answers sets the field `task` of #adminForm and posts
 *   the form - after the checked row a button needs ([data-eg-list-check]) and the question of a
 *   delete ([data-eg-question]); submitTask() runs a task of a script the same way, with
 *   {check: false} without the check of the browser;
 * - listItemTask(): the task of one row of a script, as a button of a row posts it;
 * - the list: a button of a row (.js-grid-item-action) checks its row alone and posts its task
 *   (Joomla's list-view), "check all" ([data-eg-check-all]) checks every row, and the field
 *   `boxchecked` counts the checked rows (Joomla's multiselect);
 * - showon: a field whose control group says when it applies (data-showon, as Joomla writes it)
 *   is shown only then;
 * - the rows of a subform (joomla-field-subform): the chunk subforms.js, which the bundle loads on
 *   a screen with a subform only;
 * - the picker of a media field (.field-media-wrapper): the Media Library of WordPress, images only;
 *   the value is the path of the chosen image below the upload folder, from its address and the
 *   address of the upload folder the page names (data-eg-upload-base on the wrapper of the screen);
 * - the button of a password field shows and hides the password (Joomla's field.passwordview);
 * - the editors: a text area marked data-eg-editor (a localizable editor of the form engine)
 *   becomes the editor of WordPress where the page loaded it (wp.editor), and editorValue()
 *   answers the text of its TinyMCE while the visual editor is shown, else the text area holds it;
 *   a text area marked data-eg-code-editor (the body of an email template) becomes the code editor
 *   of WordPress (wp.codeEditor, with the settings the page names in window.eventgalleryCodeEditor),
 *   editorValue() answers its text first, and a post saves it into its text area;
 * - the search tools of a list ([data-eg-list-tools]): a select which changes, Enter in the search
 *   and the button Search open the address of the list with the search, the filters and the sort,
 *   on its first page, as Joomla's search tools submit the list form; Filter Options shows and
 *   hides the bar of the filters;
 * - the batch dialog of a list (a button of the toolbar with [data-eg-batch]): the content of the
 *   template the button names in a native <dialog class="eg-dialog"> inside the form of the list,
 *   so its fields are posted with the list; a button of a task inside it posts the task, as
 *   Joomla's dialog does with its toolbar button;
 * - the tabs below the cards of a form ([data-eg-tabs]): a click, the arrow keys, Home and End
 *   show a tab, and the chosen one is kept per set in the browser, as Joomla's tabs with recall.
 *
 * This folder is the platform's: the core scripts name no platform (architecture/component-backend.md,
 * "The backend host").
 */

const handlers = [];

/** The code editors of the page by the id of their text area: their CodeMirror instances. */
const codeEditors = {};

/** The form of a screen: the list form or the edit form. */
function formOf(root) {
    return root.querySelector('#adminForm');
}

/** The wrapper of the screen, which says the sentences and the addresses of the page. */
function screenOf(element) {
    return element.closest('.eventgallery-admin') || document.querySelector('.eventgallery-admin');
}

/** Posts a form as its submit button would, so that the browser checks its required fields. */
export function post(form) {
    // a code editor keeps its text to itself until it is saved into its text area
    Object.keys(codeEditors).forEach((id) => codeEditors[id].save());
    if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
    } else {
        form.submit();
    }
}

function setField(form, name, value) {
    let field = form.querySelector('input[name="' + name + '"]');
    if (!field) {
        field = document.createElement('input');
        field.type = 'hidden';
        field.name = name;
        form.appendChild(field);
    }
    field.value = value;
}

function rows(form) {
    return Array.from(form.querySelectorAll('input[name="cid[]"]'));
}

function countChecked(form) {
    const checked = rows(form).filter((box) => box.checked).length;
    setField(form, 'boxchecked', String(checked));
    const all = form.querySelector('[data-eg-check-all]');
    if (all) {
        all.checked = checked > 0 && checked === rows(form).length;
    }
    return checked;
}

export const WordPressBackendHost = {
    tell(messages) {
        const place = document.querySelector('[data-eg-messages]');
        if (!place) {
            return;
        }
        place.textContent = '';
        const kinds = { success: 'success', message: 'success', error: 'error', danger: 'error', warning: 'warning', notice: 'info', info: 'info' };
        Object.keys(messages || {}).forEach((type) => {
            [].concat(messages[type] || []).forEach((text) => {
                const notice = document.createElement('div');
                notice.className = 'notice notice-' + (kinds[type] || 'info') + ' inline';
                const line = document.createElement('p');
                line.textContent = String(text);
                notice.appendChild(line);
                place.appendChild(notice);
            });
        });
    },

    onTask(handler) {
        handlers.push(handler);
    },

    submitTask(task, options = {}) {
        runTask(task, null, options.check !== false);
    },

    listItemTask(boxId, task) {
        itemTask(formOf(document), boxId, task);
    },

    editorValue,
};

/**
 * The text of the editor of WordPress on the text area with the id: the content of its TinyMCE
 * while the visual editor is shown; null without one, or with the text tab shown - the text area
 * holds the text then.
 *
 * @param {string} id
 * @returns {string|null}
 */
export function editorValue(id) {
    if (codeEditors[id]) {
        return String(codeEditors[id].getValue() ?? '');
    }
    const tinymce = window.tinymce;
    const editor = tinymce && typeof tinymce.get === 'function' ? tinymce.get(id) : null;
    if (!editor || (typeof editor.isHidden === 'function' && editor.isHidden())) {
        return null;
    }
    return String(editor.getContent() ?? '');
}

/**
 * The button of a password field (.input-password-toggle, Joomla's field.passwordview): it shows
 * the password as text and hides it again, the eye crossed out while it is shown. Its words for a
 * screen reader say what a press does: the text of the field ("Show Password"), and the one the
 * screen names in data-eg-hide-password while the password is shown.
 *
 * @param {Document|HTMLElement} root
 */
export function passwordToggle(root = document) {
    root.querySelectorAll('.input-password-toggle').forEach((button) => {
        const input = button.closest('.input-group')?.querySelector('input');
        if (!input || button.hasAttribute('data-eg-toggle-ready')) {
            return;
        }
        button.setAttribute('data-eg-toggle-ready', '');
        const icon = button.querySelector('[class*="icon-eye"]');
        const words = button.querySelector('.visually-hidden');
        const show = words ? words.textContent : '';
        button.addEventListener('click', () => {
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            if (icon) {
                icon.classList.toggle('icon-eye', !reveal);
                icon.classList.toggle('icon-eye-slash', reveal);
            }
            if (words) {
                const screen = screenOf(button);
                words.textContent = reveal ? ((screen && screen.getAttribute('data-eg-hide-password')) || show) : show;
            }
            input.focus();
        });
    });
}

/**
 * Turns every text area marked data-eg-editor into the editor of WordPress, where the page loaded
 * it (wp.editor, wp_enqueue_editor()); without it the text area stays a text area. An area is
 * turned once.
 *
 * @param {Document|HTMLElement} root
 */
export function editors(root = document) {
    const api = window.wp && window.wp.editor;
    if (!api || typeof api.initialize !== 'function') {
        return;
    }
    root.querySelectorAll('textarea[data-eg-editor]').forEach((area) => {
        if (area.id && !area.hasAttribute('data-eg-editor-ready')) {
            area.setAttribute('data-eg-editor-ready', '');
            api.initialize(area.id, { tinymce: true, quicktags: true, mediaButtons: true });
        }
    });
}

/**
 * Turns every text area marked data-eg-code-editor into the code editor of WordPress, where the
 * page loaded it (wp_enqueue_code_editor(): wp.codeEditor and its settings); without it, or with
 * syntax highlighting switched off for the user, the text area stays a text area. An area is
 * turned once; its CodeMirror is kept for editorValue() and post().
 *
 * @param {Document|HTMLElement} root
 */
export function codeEditor(root = document) {
    const api = window.wp && window.wp.codeEditor;
    const settings = window.eventgalleryCodeEditor;
    if (!api || typeof api.initialize !== 'function' || !settings) {
        return;
    }
    root.querySelectorAll('textarea[data-eg-code-editor]').forEach((area) => {
        if (area.id && !codeEditors[area.id]) {
            codeEditors[area.id] = api.initialize(area, settings).codemirror;
        }
    });
}

/**
 * Runs a task of the toolbar: the handlers of the core first, else the form of the screen is
 * posted with it. A button which needs a checked row refuses without one, with the sentence of the
 * page; a delete asks its question.
 *
 * @param {string} task
 * @param {HTMLElement} button
 * @param {boolean} check whether the browser checks the fields first; Close never checks them
 * @returns {boolean} whether the task went on
 */
export function runTask(task, button, check = true) {
    const form = formOf(document);
    if (button && button.hasAttribute('data-eg-list-check') && form && countChecked(form) === 0) {
        const screen = screenOf(button);
        WordPressBackendHost.tell({ warning: [screen ? screen.getAttribute('data-eg-no-selection') || '' : ''] });
        return false;
    }
    const question = button ? button.getAttribute('data-eg-question') : null;
    if (question && !window.confirm(question)) {
        return false;
    }
    if (handlers.some((handler) => handler(task) === true)) {
        return true;
    }
    if (!form) {
        return false;
    }
    setField(form, 'task', task);
    // Close leaves the form as it is; every other task is checked by the browser first
    form.noValidate = !check || /\.cancel$/.test(task);
    post(form);
    return true;
}

/** A button of a row: its row alone checked, and the form posted with its task (Joomla's list-view). */
function rowTask(button) {
    itemTask(button.closest('form') || formOf(document), button.getAttribute('data-item-id') || '', button.getAttribute('data-item-task') || '');
}

/**
 * The task of one row (Joomla.listItemTask()): the check box with the id alone checked, and the
 * form of the list posted with the task. A box outside the form posts nothing.
 *
 * @param {HTMLFormElement|null} form
 * @param {string} boxId
 * @param {string} task
 */
export function itemTask(form, boxId, task) {
    if (!form) {
        return;
    }
    const box = document.getElementById(boxId);
    if (!box || !form.contains(box)) {
        return;
    }
    rows(form).forEach((other) => {
        other.checked = other === box;
    });
    countChecked(form);
    setField(form, 'task', task);
    post(form);
}

/**
 * The control groups with data-showon: each condition names a field (`jform[image_mode]`) and the
 * values it shows the group for, `sign` `=` or `!=`, and `op` `AND` or `OR` with the one before.
 */
export function showOn(root = document) {
    const groups = Array.from(root.querySelectorAll('[data-showon]'));
    const update = () => groups.forEach((group) => {
        let conditions = [];
        try {
            conditions = JSON.parse(group.getAttribute('data-showon') || '[]');
        } catch (e) {
            return;
        }
        let shown = null;
        conditions.forEach((condition) => {
            const form = group.closest('form') || root;
            const fields = Array.from(form.querySelectorAll('[name="' + condition.field + '"], [name="' + condition.field + '[]"]'));
            const values = fields
                .filter((field) => (field.type !== 'radio' && field.type !== 'checkbox') || field.checked)
                .map((field) => field.value);
            const found = values.some((value) => condition.values.map(String).includes(value));
            const matches = condition.sign === '!=' ? !found : found;
            if (shown === null) {
                shown = matches;
            } else if (condition.op === 'OR') {
                shown = shown || matches;
            } else {
                shown = shown && matches;
            }
        });
        group.hidden = shown === false;
    });

    root.addEventListener('change', update);
    root.addEventListener('input', update);
    update();
}

/**
 * The picker of a media field: Select opens the Media Library of WordPress for one image; the
 * chosen image becomes the value - its path below the upload folder - and the preview. Clear
 * empties both. The input says `change`, so the preview of a watermark follows.
 */
export function mediaPicker(root = document) {
    root.querySelectorAll('.field-media-wrapper').forEach((wrapper) => {
        const input = wrapper.querySelector('input.field-media-input');
        const image = wrapper.querySelector('img.media-preview');
        const empty = wrapper.querySelector('.preview_empty');
        if (!input) {
            return;
        }
        const show = (url) => {
            if (image) {
                if (url) {
                    image.src = url;
                } else {
                    image.removeAttribute('src');
                }
                image.hidden = !url;
            }
            if (empty) {
                empty.hidden = !!url;
            }
        };
        const choose = (value, url) => {
            input.value = value;
            show(url);
            input.dispatchEvent(new Event('change', { bubbles: true }));
        };

        const select = wrapper.querySelector('.button-select');
        if (select) {
            select.addEventListener('click', () => {
                const media = window.wp && window.wp.media;
                if (typeof media !== 'function') {
                    return;
                }
                const frame = media({ title: select.textContent.trim(), library: { type: 'image' }, multiple: false });
                frame.on('select', () => {
                    const chosen = frame.state().get('selection').first();
                    const url = chosen ? String(chosen.get('url') || '') : '';
                    const value = pathBelow(url, (screenOf(wrapper) || wrapper).getAttribute('data-eg-upload-base') || '');
                    if (value !== '') {
                        choose(value, url);
                    }
                });
                frame.open();
            });
        }
        const clear = wrapper.querySelector('.button-clear');
        if (clear) {
            clear.addEventListener('click', () => choose('', ''));
        }
    });
}

/**
 * The path of a file below the upload folder from its address: `2026/10/logo.png` of
 * `https://example.org/wp-content/uploads/2026/10/logo.png`. The paths of the two addresses are
 * compared, so a site which hands out its media from another host still finds it; '' for a file
 * outside the folder.
 *
 * @param {string} url
 * @param {string} base
 */
export function pathBelow(url, base) {
    if (!url || !base) {
        return '';
    }
    let file;
    let folder;
    try {
        file = new URL(url, window.location.href).pathname;
        folder = new URL(base, window.location.href).pathname;
    } catch (e) {
        return '';
    }
    folder = folder.replace(/\/?$/, '/');
    if (!file.startsWith(folder)) {
        return '';
    }
    const path = decodeURIComponent(file.slice(folder.length));
    return path.split('/').some((part) => part === '..' || part === '.') ? '' : path;
}

/**
 * The address the search tools of a list open: the address of the list (data-eg-action) with the
 * search, the filters and the sort of the tools - an empty field is no word -, without the page,
 * so a new search starts at the first page.
 *
 * @param {HTMLElement} tools
 * @returns {string}
 */
export function listToolsAddress(tools) {
    const url = new URL(tools.getAttribute('data-eg-action') || '', window.location.href);
    Array.from(url.searchParams.keys())
        .filter((name) => /^(filter|list)\[/.test(name) || name === 'limitstart')
        .forEach((name) => url.searchParams.delete(name));
    tools.querySelectorAll('[name^="filter["], [name^="list["]').forEach((field) => {
        if (field.value !== '') {
            url.searchParams.set(field.name, field.value);
        }
    });
    return url.toString();
}

/**
 * The search tools of a list stand inside the form of the list and are no form of their own: a
 * change of a select, Enter in the search and the button Search open the address of the list with
 * the fields of the tools (listToolsAddress()). Filter Options ([data-eg-list-filter-toggle])
 * shows and hides the bar of the filters it controls and says so in aria-expanded.
 *
 * @param {Document|HTMLElement} root
 * @param {function(string): void} open how an address is opened
 */
export function listTools(root = document, open = (address) => window.location.assign(address)) {
    root.querySelectorAll('[data-eg-list-tools]').forEach((tools) => {
        const go = (event) => {
            if (event) {
                event.preventDefault();
            }
            open(listToolsAddress(tools));
        };
        tools.querySelectorAll('select').forEach((select) => select.addEventListener('change', () => go()));
        tools.querySelectorAll('input[name^="filter["]').forEach((input) => {
            input.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    go(event);
                }
            });
        });
        tools.querySelectorAll('[data-eg-list-search]').forEach((button) => button.addEventListener('click', go));
        tools.querySelectorAll('[data-eg-list-filter-toggle]').forEach((button) => {
            const bar = tools.querySelector('[data-eg-list-filters]');
            if (!bar) {
                return;
            }
            button.addEventListener('click', (event) => {
                event.preventDefault();
                bar.hidden = !bar.hidden;
                button.setAttribute('aria-expanded', bar.hidden ? 'false' : 'true');
            });
        });
    });
}

/**
 * Opens the batch dialog of a list: the content of the template the button names
 * (data-eg-batch, an id) in a native dialog inside the form of the list (concepts/backend-design.md,
 * "Dialogs"): the header with the sentence of the button (data-eg-batch-header) and the close
 * button, the body with the fields. The dialog is made once and kept, so what was chosen stays
 * when it is opened again; Escape and the close button close it, and the focus goes back to the
 * button. A button of a task inside it ([data-eg-task]) posts the list with its task. Without a
 * checked row the dialog does not open and says the sentence of the page.
 *
 * @param {HTMLElement} button
 * @returns {HTMLDialogElement|null} the dialog, null when it did not open
 */
export function openBatch(button) {
    const form = formOf(document);
    const target = button.getAttribute('data-eg-batch') || '';
    const template = /^#[a-z][a-z0-9-]*$/.test(target) ? document.querySelector(target) : null;
    if (!form || !template || !('content' in template)) {
        return null;
    }
    if (button.hasAttribute('data-eg-list-check') && countChecked(form) === 0) {
        const screen = screenOf(button);
        WordPressBackendHost.tell({ warning: [screen ? screen.getAttribute('data-eg-no-selection') || '' : ''] });
        return null;
    }

    let dialog = form.querySelector('dialog[data-eg-batch-dialog]');
    if (!dialog) {
        dialog = document.createElement('dialog');
        dialog.className = 'eg-dialog eg-batch-dialog';
        dialog.setAttribute('data-eg-batch-dialog', '');
        dialog.setAttribute('aria-labelledby', 'eg-batch-dialog-heading');

        const header = document.createElement('div');
        header.className = 'eg-dialog__header';
        const heading = document.createElement('h2');
        heading.id = 'eg-batch-dialog-heading';
        heading.textContent = button.getAttribute('data-eg-batch-header') || button.textContent.trim();
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'btn-close';
        close.setAttribute('aria-label', button.getAttribute('data-eg-close') || '');
        close.setAttribute('data-eg-dialog-close', '');
        close.addEventListener('click', () => dialog.close());
        header.append(heading, close);

        const body = document.createElement('div');
        body.className = 'eg-dialog__body';
        body.appendChild(template.content.cloneNode(true));
        dialog.append(header, body);
        form.appendChild(dialog);

        dialog.querySelectorAll('[data-eg-task]').forEach((task) => {
            task.addEventListener('click', (event) => {
                event.preventDefault();
                runTask(task.getAttribute('data-eg-task') || '', null);
            });
        });
        // Enter in a field of the dialog would post the list without the task
        dialog.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && event.target instanceof HTMLInputElement) {
                event.preventDefault();
            }
        });
    }
    dialog.onclose = () => button.focus();
    dialog.showModal();

    return dialog;
}

/**
 * The storage of the browser, where the chosen tab of a set is kept; null where the browser keeps
 * nothing (a private window, blocked site data).
 *
 * @returns {Storage|null}
 */
function browserStorage() {
    try {
        return window.localStorage;
    } catch (e) {
        return null;
    }
}

/**
 * The tabs below the cards of a form ([data-eg-tabs], BackendView::showTabs()), as Joomla's tabs
 * with `recall`: a click on a tab shows its panel; the arrow keys, Home and End move to a tab and
 * show it (selection follows focus). The chosen tab is kept per set in the storage of the browser
 * and chosen again when the screen opens.
 *
 * @param {Document|HTMLElement} root
 * @param {Storage|null} storage
 */
export function tabs(root = document, storage = browserStorage()) {
    root.querySelectorAll('[data-eg-tabs]').forEach((set) => {
        if (set.hasAttribute('data-eg-tabs-ready')) {
            return;
        }
        set.setAttribute('data-eg-tabs-ready', '');
        const key = 'eventgallery-tabs-' + set.getAttribute('data-eg-tabs');
        const buttons = Array.from(set.querySelectorAll('[role="tab"]'));
        const choose = (chosen, focus) => {
            buttons.forEach((button) => {
                const selected = button === chosen;
                button.setAttribute('aria-selected', selected ? 'true' : 'false');
                button.tabIndex = selected ? 0 : -1;
                const panel = set.ownerDocument.getElementById(button.getAttribute('aria-controls') || '');
                if (panel) {
                    panel.hidden = !selected;
                }
            });
            if (focus) {
                chosen.focus();
            }
            try {
                storage?.setItem(key, chosen.getAttribute('data-eg-tab') || '');
            } catch (e) {
                // a browser which keeps nothing opens the first tab again
            }
        };

        buttons.forEach((button, index) => {
            button.addEventListener('click', () => choose(button, false));
            button.addEventListener('keydown', (event) => {
                const next = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: buttons.length - 1 }[event.key];
                if (next === undefined) {
                    return;
                }
                event.preventDefault();
                choose(buttons[(next + buttons.length) % buttons.length], true);
            });
        });

        let kept = null;
        try {
            kept = storage?.getItem(key) ?? null;
        } catch (e) {
            kept = null;
        }
        const remembered = buttons.find((button) => button.getAttribute('data-eg-tab') === kept);
        if (remembered) {
            choose(remembered, false);
        }
    });
}

/**
 * Wires a screen of the plugin: the toolbar, the rows of a list, showon, the picker and the search
 * tools of a list, the tabs of a form.
 *
 * @param {Document|HTMLElement} root
 */
export function attach(root = document) {
    root.querySelectorAll('[data-eg-toolbar] [data-eg-task]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            const actions = button.closest('details[data-eg-actions]');
            if (actions) {
                actions.open = false;
            }
            runTask(button.getAttribute('data-eg-task') || '', button);
        });
    });
    root.querySelectorAll('[data-eg-toolbar] [data-eg-batch]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            const actions = button.closest('details[data-eg-actions]');
            if (actions) {
                actions.open = false;
            }
            openBatch(button);
        });
    });
    root.querySelectorAll('.js-grid-item-action[data-item-task]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            rowTask(button);
        });
    });
    const form = formOf(root);
    if (form) {
        const all = form.querySelector('[data-eg-check-all]');
        if (all) {
            all.addEventListener('change', () => {
                rows(form).forEach((box) => {
                    box.checked = all.checked;
                });
                countChecked(form);
            });
        }
        rows(form).forEach((box) => box.addEventListener('change', () => countChecked(form)));
    }
    showOn(root);
    mediaPicker(root);
    editors(root);
    codeEditor(root);
    passwordToggle(root);
    listTools(root);
    tabs(root);
}
