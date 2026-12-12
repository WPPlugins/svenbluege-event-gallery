/**
 * The form of one event (admin/tmpl/event/default.php, admin/src/Field/FoldertypeField.php).
 *
 * - The source ([data-eg-source]): a radio button per source (jform[foldertypeid]). Choosing one
 *   shows the fields of that source only ([data-eg-source-panel]) and its sentence
 *   ([data-eg-source-hint]), makes its folder input the required one (the class and the attribute
 *   Joomla's form validation reads, the star of its label) and copies its value into the hidden
 *   jform[folder], which the form posts. Elements with [data-eg-source-only="2 5"] show only for
 *   those sources (the note of the image order for Flickr, the watermark note for remote sources).
 * - Flickr: the account select and the album name are copied into jform[flickraccountid] and
 *   jform[flickrtitle]; the album dialog (FlickrAlbumDialog.js) fires "change" on both inputs.
 * - Google Photos: the shared album links, an editor over jform[googlephotossharedpageurl] (the
 *   links separated by ";"): add, move up and down, remove, every button named after its link and
 *   every change announced in a polite live region.
 * - "Edit this set" ([data-eg-formatset-edit]) follows the format set select; the option "Default
 *   set (X)" (0) opens the default set ([data-eg-formatset-default]).
 *
 * The form posts the fields it always posted. See documentation_internal/concepts/event-screens.md,
 * "The event form".
 */
import { sprintf } from './Sprintf.js';

/**
 * The links of jform[googlephotossharedpageurl]: split at ";", trimmed, empty ones left out.
 *
 * @param {string|null|undefined} value
 * @returns {string[]}
 */
export function parseLinks(value) {
    return String(value || '').split(';').map((link) => link.trim()).filter((link) => link.length > 0);
}

/**
 * @param {string[]} links
 * @returns {string} the value of jform[googlephotossharedpageurl]
 */
export function serializeLinks(links) {
    return links.join(';');
}

/**
 * Adds a link at the end, unless it is empty or already in the list.
 *
 * @param {string[]} links
 * @param {string} link as typed
 * @returns {{links: string[], result: 'added'|'empty'|'duplicate'}}
 */
export function addLink(links, link) {
    const value = String(link || '').trim();
    if (value === '') {
        return { links, result: 'empty' };
    }
    if (links.indexOf(value) !== -1) {
        return { links, result: 'duplicate' };
    }
    return { links: links.concat([value]), result: 'added' };
}

/**
 * Moves the link at index by delta places (-1 up, 1 down); a move beyond the ends changes nothing.
 *
 * @param {string[]} links
 * @param {number} index
 * @param {number} delta
 * @returns {string[]}
 */
export function moveLink(links, index, delta) {
    const target = index + delta;
    if (index < 0 || index >= links.length || target < 0 || target >= links.length) {
        return links;
    }
    const result = links.slice();
    const [link] = result.splice(index, 1);
    result.splice(target, 0, link);
    return result;
}

/**
 * @param {string[]} links
 * @param {number} index
 * @returns {string[]}
 */
export function removeLink(links, index) {
    if (index < 0 || index >= links.length) {
        return links;
    }
    const result = links.slice();
    result.splice(index, 1);
    return result;
}

/**
 * Whether a link may become the href of an anchor: only web addresses, never javascript: and the like.
 *
 * @param {string} link
 * @returns {boolean}
 */
export function isWebAddress(link) {
    return /^https?:\/\//i.test(String(link || '').trim());
}

/**
 * The editor of the shared album links of Google Photos.
 */
export class SharedLinksEditor {
    /**
     * @param {HTMLElement} root the element which holds the input, the list and the hidden field
     * @param {HTMLInputElement} hidden jform[googlephotossharedpageurl]
     * @param {Record<string, string>} texts see FoldertypeField::LINK_TEXT_KEYS
     */
    constructor(root, hidden, texts) {
        this.root = root;
        this.hidden = hidden;
        this.texts = texts || {};
        this.input = root.querySelector('[data-eg-link-input]');
        this.addButton = root.querySelector('[data-eg-link-add]');
        this.list = root.querySelector('[data-eg-links-list]');
        this.empty = root.querySelector('[data-eg-links-empty]');
        this.live = root.querySelector('[data-eg-links-live]');

        if (this.addButton) {
            this.addButton.addEventListener('click', () => this.add());
        }
        if (this.input) {
            // Enter adds the link instead of submitting the page
            this.input.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    this.add();
                }
            });
        }
        if (this.list) {
            this.list.addEventListener('click', (event) => {
                const button = event.target instanceof Element ? event.target.closest('[data-eg-link-action]') : null;
                if (!button || button.getAttribute('aria-disabled') === 'true') {
                    return;
                }
                const index = Number(button.getAttribute('data-eg-link-index'));
                const action = button.getAttribute('data-eg-link-action');
                if (action === 'up' || action === 'down') {
                    this.move(index, action === 'up' ? -1 : 1);
                } else if (action === 'remove') {
                    this.remove(index);
                }
            });
        }

        this.render();
    }

    get links() {
        return parseLinks(this.hidden.value);
    }

    set links(links) {
        this.hidden.value = serializeLinks(links);
        this.hidden.dispatchEvent(new Event('change', { bubbles: true }));
        this.render();
    }

    text(name, ...values) {
        return sprintf(this.texts[name] || name, ...values);
    }

    announce(message) {
        if (this.live) {
            this.live.textContent = message;
        }
    }

    add() {
        const { links, result } = addLink(this.links, this.input ? this.input.value : '');
        if (result === 'empty') {
            this.announce(this.text('emptyInput'));
        } else if (result === 'duplicate') {
            this.announce(this.text('duplicate'));
        } else {
            this.links = links;
            this.input.value = '';
            this.announce(this.text('added', links.length));
        }
        if (this.input) {
            this.input.focus();
        }
    }

    move(index, delta) {
        const links = moveLink(this.links, index, delta);
        this.links = links;
        const target = index + delta;
        this.announce(this.text('moved', index + 1, target + 1));
        // the focus stays on the button which was pressed, in the row which moved
        this.focusButton(target, delta < 0 ? 'up' : 'down');
    }

    remove(index) {
        this.links = removeLink(this.links, index);
        this.announce(this.text('removed', index + 1));
        const count = this.links.length;
        if (count === 0) {
            if (this.input) {
                this.input.focus();
            }
        } else {
            this.focusButton(Math.min(index, count - 1), 'remove');
        }
    }

    focusButton(index, action) {
        const button = this.list.querySelector(`[data-eg-link-action="${action}"][data-eg-link-index="${index}"]`);
        if (button) {
            button.focus();
        }
    }

    render() {
        if (!this.list) {
            return;
        }
        const links = this.links;
        this.list.textContent = '';
        links.forEach((link, index) => {
            const number = index + 1;
            const item = document.createElement('li');
            item.className = 'eg-source-links__item';
            // the row of a link of the list (not a link itself)
            item.setAttribute('data-eg-link-row', String(index));

            const counter = document.createElement('span');
            counter.className = 'eg-source-links__number';
            counter.setAttribute('aria-hidden', 'true');
            counter.textContent = number + '.';
            item.appendChild(counter);

            let target;
            if (isWebAddress(link)) {
                target = document.createElement('a');
                target.href = link;
                target.target = '_blank';
                target.rel = 'noopener noreferrer';
            } else {
                target = document.createElement('span');
            }
            target.className = 'eg-source-links__url';
            target.textContent = link;
            item.appendChild(target);

            const actions = document.createElement('span');
            actions.className = 'eg-source-links__actions';
            actions.appendChild(this.button('up', index, 'icon-chevron-up', this.text('up', number), index === 0));
            actions.appendChild(this.button('down', index, 'icon-chevron-down', this.text('down', number), index === links.length - 1));
            actions.appendChild(this.button('remove', index, 'icon-trash', this.text('remove', number), false));
            item.appendChild(actions);

            this.list.appendChild(item);
        });
        this.list.hidden = links.length === 0;
        if (this.empty) {
            this.empty.hidden = links.length > 0;
        }
    }

    button(action, index, icon, label, disabled) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-link eg-source-links__button' + (action === 'remove' ? ' eg-source-links__button--remove' : '');
        button.setAttribute('data-eg-link-action', action);
        button.setAttribute('data-eg-link-index', String(index));
        button.setAttribute('aria-label', label);
        button.title = label;
        // the ends stay focusable, so a move keeps the focus on the button which was pressed
        if (disabled) {
            button.setAttribute('aria-disabled', 'true');
        }
        const glyph = document.createElement('span');
        glyph.className = icon;
        glyph.setAttribute('aria-hidden', 'true');
        button.appendChild(glyph);
        return button;
    }
}

export default class EventForm {
    /** The folder type id of Flickr (FlickrFolder::ID). */
    static FLICKR = 2;

    /**
     * @param {HTMLFormElement} form [data-eg-event-form]
     */
    constructor(form) {
        this.form = form;
        this.source = form.querySelector('[data-eg-source]');
        this.folder = form.querySelector('#jform_folder');
        this.flickrAccountField = form.querySelector('#jform_flickraccountid');
        this.flickrTitleField = form.querySelector('#jform_flickrtitle');
        this.flickrAccount = form.querySelector('[data-eg-flickr-account]');
        this.flickrTitle = form.querySelector('[data-eg-flickr-title]');

        if (this.source) {
            this.source.addEventListener('change', (event) => this.onChange(event));
            this.source.addEventListener('input', (event) => this.onInput(event));

            const links = this.source.querySelector('[data-eg-google-links]');
            const hidden = form.querySelector('#jform_googlephotossharedpageurl');
            if (links && hidden) {
                let texts = {};
                try {
                    texts = JSON.parse(this.source.getAttribute('data-eg-link-texts') || '{}');
                } catch (e) {
                    texts = {};
                }
                // the list sits next to the control group of the input
                this.links = new SharedLinksEditor(links.parentElement, hidden, texts);
            }

            this.choose(this.current());
        }

        // the copies are written again right before the form is sent
        form.addEventListener('submit', () => this.beforeSubmit());

        const formatSet = form.querySelector('#jform_imagetypesetid');
        const edit = form.querySelector('[data-eg-formatset-edit]');
        if (formatSet && edit) {
            formatSet.addEventListener('change', () => EventForm.followFormatSet(formatSet, edit));
            EventForm.followFormatSet(formatSet, edit);
        }
    }

    static init(root = document) {
        root.querySelectorAll('form[data-eg-event-form]').forEach((form) => {
            if (!form.egEventForm) {
                form.egEventForm = new EventForm(form);
            }
        });
    }

    /**
     * "Edit this set" links the chosen set - the default set for "Default set (X)" -, and is hidden
     * while there is none. The id of the address the page wrote is changed, so the link keeps the
     * address of the platform (the admin page of WordPress); an address without an id is the
     * internal one of the attribute with the id behind it.
     */
    static followFormatSet(select, link) {
        let id = parseInt(select.value, 10);
        if (!(id > 0)) {
            id = parseInt(link.getAttribute('data-eg-formatset-default'), 10);
        }
        const paragraph = link.parentElement;
        if (!(id > 0)) {
            paragraph.hidden = true;
            return;
        }
        paragraph.hidden = false;
        const href = link.getAttribute('href') || '';
        link.setAttribute('href', /[?&]id=\d*/.test(href) ? href.replace(/([?&]id=)\d*/, '$1' + id) : link.getAttribute('data-eg-formatset-edit') + id);
    }

    /**
     * @returns {number} the id of the chosen source
     */
    current() {
        const checked = this.source.querySelector('[data-eg-source-option]:checked');
        return checked ? Number(checked.value) : Number(this.source.getAttribute('data-eg-source-current'));
    }

    onChange(event) {
        const target = event.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }
        if (target.matches('[data-eg-source-option]')) {
            this.choose(Number(target.value));
        } else if (target.matches('[data-eg-folder-input]')) {
            this.sync();
        } else if (target === this.flickrAccount || target === this.flickrTitle) {
            this.syncFlickr();
        }
    }

    onInput(event) {
        if (event.target instanceof HTMLElement && event.target.matches('[data-eg-folder-input]')) {
            this.sync();
        }
    }

    /**
     * Shows the fields of a source and makes its folder input the required one.
     *
     * @param {number} source a folder type id
     */
    choose(source) {
        this.source.setAttribute('data-eg-source-current', String(source));
        this.source.querySelectorAll('[data-eg-source-panel]').forEach((panel) => {
            panel.hidden = Number(panel.getAttribute('data-eg-source-panel')) !== source;
        });
        this.source.querySelectorAll('[data-eg-source-hint]').forEach((hint) => {
            hint.hidden = Number(hint.getAttribute('data-eg-source-hint')) !== source;
        });
        this.source.querySelectorAll('[data-eg-folder-input]').forEach((input) => {
            const required = Number(input.getAttribute('data-eg-folder-input')) === source;
            input.required = required;
            input.classList.toggle('required', required);
            const label = this.form.querySelector(`label[for="${input.id}"]`);
            if (label) {
                label.classList.toggle('required', required);
                const star = label.querySelector('[data-eg-required-star]');
                if (star) {
                    star.hidden = !required;
                }
                if (!required) {
                    // an error of a source which is not chosen any more is gone with it
                    input.classList.remove('invalid', 'form-control-danger');
                    input.removeAttribute('aria-invalid');
                    label.classList.remove('invalid');
                    const message = label.querySelector('.form-control-feedback');
                    if (message) {
                        message.remove();
                    }
                }
            }
        });
        this.form.querySelectorAll('[data-eg-source-only]').forEach((element) => {
            const sources = (element.getAttribute('data-eg-source-only') || '').split(/\s+/).map(Number);
            element.hidden = sources.indexOf(source) === -1;
        });
        this.sync();
    }

    /**
     * @returns {HTMLInputElement|null} the folder input of the chosen source
     */
    folderInput() {
        return this.source ? this.source.querySelector(`[data-eg-folder-input="${this.current()}"]`) : null;
    }

    /**
     * Copies the folder of the chosen source into jform[folder].
     */
    sync() {
        const input = this.folderInput();
        if (input && this.folder) {
            this.folder.value = input.value;
        }
    }

    /**
     * Before the form is sent: the folder once more, and for a Flickr event which has no account
     * yet the account the select shows - it used to be copied only when the select was changed, so
     * a new event with the first account left it empty.
     */
    beforeSubmit() {
        this.sync();
        if (this.source && this.current() === EventForm.FLICKR && this.flickrAccount && this.flickrAccountField
            && this.flickrAccountField.value === '') {
            this.flickrAccountField.value = this.flickrAccount.value;
        }
    }

    /**
     * Copies the Flickr account and the name of the album, when one of them changed.
     */
    syncFlickr() {
        if (this.flickrAccount && this.flickrAccountField) {
            this.flickrAccountField.value = this.flickrAccount.value;
        }
        if (this.flickrTitle && this.flickrTitleField) {
            this.flickrTitleField.value = this.flickrTitle.value;
        }
    }
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => EventForm.init());
    } else {
        EventForm.init();
    }
}
