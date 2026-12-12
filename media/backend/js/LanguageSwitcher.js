/**
 * The language switcher of the localizable fields (Site\Library\Form\LanguageSwitcherMarkup, used
 * by the localizable text and the localizable editor on both platforms).
 *
 * The field renders the final state: a row of pills (role="tablist", one role="tab" per language,
 * the default site language first and selected), one panel (role="tabpanel") with one row per
 * language, the count line and the hidden input with the JSON:
 *
 *   <div data-eg-langswitch data-eg-langswitch-default="en-GB" data-eg-langswitch-count="%1$d of %2$d languages">
 *     <div role="tablist">
 *       <button role="tab" data-eg-lang-tab="en-GB" aria-selected="true" data-eg-lang-filled="true">
 *         <svg data-eg-lang-glyph="filled"> <svg data-eg-lang-glyph="empty" hidden> en-GB
 *         <span data-eg-lang-missing hidden> – not translated</span>
 *       </button> ...
 *     </div>
 *     <div role="tabpanel">
 *       <div data-eg-lang-row="en-GB"> <label class="visually-hidden"> <input data-tag="en-GB"> </div>
 *       <div data-eg-lang-row="de-DE" class="visually-hidden"> ... </div>
 *       <div data-eg-lang-row="fr-FR" data-eg-lang-editor="jform_textfr_FR" hidden> (an editor) </div>
 *     </div>
 *     <p data-eg-lang-count>2 of 3 languages</p>
 *     <input type="hidden" ...>
 *   </div>
 *
 * The script selects a language (click, arrow keys, Home, End - selection follows focus), shows
 * its row and hides the others: an input only visually (it stays in the accessibility tree with
 * its label, out of the tab order), an editor with `hidden`. A language picked by hand is picked
 * in the other switchers of the same form as well, so the texts of a record are translated in one
 * go. It keeps the pills (check or empty circle, " – not translated") and the count up to date as
 * the texts change. The hidden input of a text is LocalizableText.js's. For the editors this
 * script writes it: the wrapper of a localizable editor names its hidden input
 * (data-eg-localizable-editor), and when a form is sent the texts of its editors - asked of the
 * host of the backend, which knows the editor of the platform - go into it as JSON,
 * {"en-GB": "...", "de-DE": "..."}; a text of blanks only is left out, and no text is ''.
 *
 * See documentation_internal/concepts/backend-design.md, "Texts per language".
 */
import { sprintf } from './Sprintf.js';
import { backendHost } from './BackendHost.js';

/** the input of a language which is not selected: Bootstrap's class, read by a screen reader, not seen */
const INACTIVE = 'visually-hidden';

export default class LanguageSwitcher {

    /**
     * Wires every switcher below root which is not wired yet.
     *
     * @param {ParentNode} root
     */
    static init(root = document) {
        root.querySelectorAll('[data-eg-langswitch]').forEach(element => {
            if (!element.egLanguageSwitcher) {
                element.egLanguageSwitcher = new LanguageSwitcher(element);
            }
        });
    }

    /**
     * @param {HTMLElement} element [data-eg-langswitch]
     */
    constructor(element) {
        this.element = element;
        this.tabs = Array.from(element.querySelectorAll('[data-eg-lang-tab]'));
        this.rows = Array.from(element.querySelectorAll('[data-eg-lang-row]'));
        this.panel = element.querySelector('[role="tabpanel"]');
        this.count = element.querySelector('[data-eg-lang-count]');
        this.countText = element.getAttribute('data-eg-langswitch-count') || '%1$d / %2$d';

        this.tabs.forEach(tab => {
            tab.addEventListener('click', () => this.select(tab.getAttribute('data-eg-lang-tab'), { follow: true }));
            tab.addEventListener('keydown', event => this.onKeydown(event, tab));
        });

        this.rows.forEach(row => {
            const tag = row.getAttribute('data-eg-lang-row');
            // typing in an input, or in the plain textarea of the editor "None"
            row.addEventListener('input', () => this.refresh());
            // a screen reader user may reach the input of another language: show what has the focus
            row.addEventListener('focusin', () => {
                if (this.selected() !== tag) {
                    this.select(tag);
                }
            });
        });

        // an editor tells nobody that its text changed; its state is read when the focus leaves it
        element.addEventListener('focusout', () => this.refresh());
    }

    /**
     * @returns {string|null} the tag of the selected language
     */
    selected() {
        const tab = this.tabs.find(item => item.getAttribute('aria-selected') === 'true');
        return tab ? tab.getAttribute('data-eg-lang-tab') : null;
    }

    /**
     * Selects a language: its pill, its row; the other rows are hidden.
     *
     * @param {string} tag
     * @param {{focus?: boolean, follow?: boolean}} options focus: move the focus to the pill (arrow
     *   keys); follow: pick the language in the other switchers of the form too (a pick by hand)
     * @returns {boolean} whether the switcher has that language
     */
    select(tag, { focus = false, follow = false } = {}) {
        const tab = this.tabs.find(item => item.getAttribute('data-eg-lang-tab') === tag);
        if (!tab) {
            return false;
        }

        // the text of an editor is read while it is still there to be read
        this.refresh();

        this.tabs.forEach(item => {
            const on = item === tab;
            item.setAttribute('aria-selected', on ? 'true' : 'false');
            item.tabIndex = on ? 0 : -1;
        });

        if (this.panel) {
            this.panel.setAttribute('aria-labelledby', tab.id);
        }

        this.rows.forEach(row => this.show(row, row.getAttribute('data-eg-lang-row') === tag));

        if (focus) {
            tab.focus();
        }

        if (follow) {
            const scope = this.element.closest('form') || this.element.ownerDocument;
            scope.querySelectorAll('[data-eg-langswitch]').forEach(other => {
                if (other !== this.element && other.egLanguageSwitcher) {
                    other.egLanguageSwitcher.select(tag);
                }
            });
        }

        return true;
    }

    /**
     * @param {HTMLElement} row
     * @param {boolean} on
     */
    show(row, on) {
        if (row.hasAttribute('data-eg-lang-editor')) {
            const wasHidden = row.hidden;
            row.hidden = !on;
            if (on && wasHidden) {
                LanguageSwitcher.repaint(row);
            }
            return;
        }

        row.classList.toggle(INACTIVE, !on);
        row.querySelectorAll('input, textarea').forEach(input => {
            if (on) {
                input.removeAttribute('tabindex');
            } else {
                input.setAttribute('tabindex', '-1');
            }
        });
    }

    /**
     * An editor which was hidden lays itself out again: TinyMCE measures its toolbar when the window
     * is resized, CodeMirror when it becomes visible.
     *
     * @param {HTMLElement} row
     */
    static repaint(row) {
        const view = row.ownerDocument.defaultView;
        if (view) {
            view.dispatchEvent(new Event('resize'));
        }
    }

    /**
     * @param {KeyboardEvent} event
     * @param {HTMLElement} tab
     */
    onKeydown(event, tab) {
        const count = this.tabs.length;
        const index = this.tabs.indexOf(tab);
        const rtl = this.element.closest('[dir="rtl"]') !== null;
        let next;

        switch (event.key) {
            case 'ArrowRight':
                next = rtl ? index - 1 : index + 1;
                break;
            case 'ArrowLeft':
                next = rtl ? index + 1 : index - 1;
                break;
            case 'Home':
                next = 0;
                break;
            case 'End':
                next = count - 1;
                break;
            default:
                return;
        }

        event.preventDefault();
        const target = this.tabs[(next + count) % count];
        this.select(target.getAttribute('data-eg-lang-tab'), { focus: true, follow: true });
    }

    /**
     * The text of a language: the value of its input, or of its editor.
     *
     * @param {HTMLElement} row
     * @returns {string}
     */
    static valueOf(row) {
        const editorId = row.getAttribute('data-eg-lang-editor');
        if (editorId) {
            let value = null;
            try {
                value = backendHost().editorValue(editorId);
            } catch (e) {
                // an editor which is not ready yet: its textarea still holds the stored text
            }
            if (value !== null && value !== undefined) {
                return String(value);
            }
            const textarea = row.ownerDocument.getElementById(editorId);
            return textarea ? textarea.value : '';
        }

        const input = row.querySelector('input, textarea');
        return input ? input.value : '';
    }

    /**
     * Brings the pills and the count in line with the texts. A text of blanks only counts as empty,
     * like in the JSON which is saved.
     */
    refresh() {
        let filled = 0;

        this.rows.forEach(row => {
            const tag = row.getAttribute('data-eg-lang-row');
            const tab = this.tabs.find(item => item.getAttribute('data-eg-lang-tab') === tag);
            const isFilled = LanguageSwitcher.valueOf(row).trim().length > 0;
            if (isFilled) {
                filled++;
            }
            if (!tab) {
                return;
            }
            tab.setAttribute('data-eg-lang-filled', isFilled ? 'true' : 'false');
            tab.querySelectorAll('[data-eg-lang-glyph]').forEach(glyph => {
                const show = glyph.getAttribute('data-eg-lang-glyph') === (isFilled ? 'filled' : 'empty');
                if (show) {
                    glyph.removeAttribute('hidden');
                } else {
                    glyph.setAttribute('hidden', '');
                }
            });
            tab.querySelectorAll('[data-eg-lang-missing]').forEach(missing => {
                missing.hidden = isFilled;
            });
        });

        if (this.count) {
            this.count.textContent = sprintf(this.countText, filled, this.rows.length);
        }
    }
}

/**
 * Writes the texts of the localizable editors of a form into their hidden inputs as JSON: what
 * the form posts as the value of each field.
 *
 * @param {HTMLFormElement} form
 */
export function writeEditors(form) {
    form.querySelectorAll('[data-eg-localizable-editor]').forEach(wrapper => {
        const data = {};
        wrapper.querySelectorAll('[data-eg-lang-editor]').forEach(row => {
            const value = LanguageSwitcher.valueOf(row);
            if (value && value.trim().length > 0) {
                data[row.getAttribute('data-eg-lang-row')] = value;
            }
        });
        const input = form.ownerDocument.getElementById(wrapper.getAttribute('data-eg-localizable-editor'));
        if (input) {
            const json = JSON.stringify(data);
            input.value = json.length < 3 ? '' : json;
        }
    });
}

document.addEventListener('DOMContentLoaded', () => LanguageSwitcher.init());
// before the handlers of the form itself, also for a form a script loads into the page later
document.addEventListener('submit', event => {
    if (event.target instanceof HTMLFormElement) {
        writeEditors(event.target);
    }
}, true);
// the image list loads the form of an image into the page (FileList.js)
document.addEventListener('eventgallery.localizableContentLoaded', () => LanguageSwitcher.init());
