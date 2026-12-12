/**
 * The small behaviours of the event list (admin/tmpl/events/default.php), its batch dialog
 * (the snippet events/batch) and the event picker (modal.php). All of them listen on the document,
 * because Joomla's dialog puts the batch form into the page only when it opens.
 *
 * - The password of an event: the eye button next to the badge "Password" shows and hides it.
 *     <button data-eg-password-toggle aria-pressed="false" aria-controls="eg-password-12">
 *     <code id="eg-password-12" hidden>secret</code>
 * - The batch dialog: the user group select is on only while "Replace them with" is chosen, the
 *   password input is off while "Remove the password" is ticked.
 *     <input type="radio" data-eg-batch-usergroup-action value="keep|replace" aria-controls="batch-usergroup">
 *     <input type="checkbox" data-eg-batch-password-remove aria-controls="batch-password">
 * - The picker: a title hands its event to the page which opened the picker.
 *     <table data-eg-pick-function="jSelectEvent_jform_folder">
 *     <button data-eg-pick-event data-eg-folder="2025-10-01_La_Palma" data-eg-title="La Palma">
 * - The handle ([data-eg-events-handle], shown while the list may be reordered) drags an event to
 *   another place of the page (RowDrag.js, shared with the image list); the drop posts
 *   events.moveto with the new position through the form of the list ([data-eg-events-position]).
 *   The arrows next to it are the keyboard's way.
 *
 * See documentation_internal/concepts/event-screens.md.
 */
import { backendHost } from './BackendHost.js';

export default class EventList {

    /**
     * @param {Document|HTMLElement} root
     * @param {Window} parentWindow the page which opened the picker
     * @returns {Promise<void>} resolved once the handle is wired (at once without one)
     */
    static init(root = document, parentWindow = window.parent) {

        root.addEventListener('click', event => {
            const target = event.target;
            if (!target || !target.closest) {
                return;
            }

            const toggle = target.closest('[data-eg-password-toggle]');
            if (toggle) {
                event.preventDefault();
                EventList.togglePassword(toggle);
                return;
            }

            const pick = target.closest('[data-eg-pick-event]');
            if (pick) {
                event.preventDefault();
                EventList.pick(pick, parentWindow);
            }
        });

        root.addEventListener('change', event => {
            const target = event.target;
            if (!target || !target.matches) {
                return;
            }

            if (target.matches('[data-eg-batch-usergroup-action]')) {
                EventList.switchUsergroups(target);
            } else if (target.matches('[data-eg-batch-password-remove]')) {
                EventList.switchPassword(target);
            }
        });

        return EventList.initDrag(root);
    }

    /**
     * The handle, as a chunk loaded only while the list has one: the bundle of the screens of
     * the WordPress plugin loads this script on every page and stays within its budget.
     *
     * @param {Document|HTMLElement} root
     * @returns {Promise<void>}
     */
    static initDrag(root) {
        const tbody = root.querySelector ? root.querySelector('#eventsList tbody') : null;
        if (!tbody || !tbody.querySelector('[data-eg-events-handle]')) {
            return Promise.resolve();
        }

        return import(/* webpackChunkName: "backend-rowdrag" */ './RowDrag.js').then(({default: RowDrag}) => RowDrag.init(tbody, {
            row: 'tr[data-eg-event]',
            handle: '[data-eg-events-handle]',
            dragging: 'eg-list-row--dragging',
            onDrop: (row, position) => EventList.moveTo(row, position)
        }));
    }

    /**
     * Moves an event to a position of the order: events.moveto with the row's check box and the
     * position in the hidden field of the form of the list.
     *
     * @param {HTMLElement} row
     * @param {number} position
     */
    static moveTo(row, position) {
        const form = row.closest('form');
        const input = form ? form.querySelector('[data-eg-events-position]') : null;
        const box = row.querySelector('input[name="cid[]"]');
        if (!input || !box) {
            return;
        }
        input.value = String(position);
        backendHost().listItemTask(box.id, 'events.moveto');
    }

    /**
     * Shows or hides the password next to the button; the name of the button stays, its pressed
     * state and the eye say what is shown.
     *
     * @param {HTMLElement} button
     */
    static togglePassword(button) {
        const value = document.getElementById(button.getAttribute('aria-controls'));
        if (value === null) {
            return;
        }

        const show = button.getAttribute('aria-pressed') !== 'true';
        value.hidden = !show;
        button.setAttribute('aria-pressed', show ? 'true' : 'false');

        const icon = button.querySelector('[class^="icon-"]');
        if (icon) {
            icon.className = show ? 'icon-eye-slash' : 'icon-eye';
        }
    }

    /**
     * @param {HTMLInputElement} radio a radio of the user group choice
     */
    static switchUsergroups(radio) {
        const select = EventList.controlled(radio);
        if (select === null || !radio.checked) {
            return;
        }

        select.disabled = radio.value !== 'replace';
    }

    /**
     * @param {HTMLInputElement} checkbox "Remove the password"
     */
    static switchPassword(checkbox) {
        const input = EventList.controlled(checkbox);
        if (input === null) {
            return;
        }

        input.disabled = checkbox.checked;
        if (checkbox.checked) {
            input.value = '';
        }
    }

    /**
     * The element an input names in aria-controls, looked for next to the input first: the batch
     * form exists twice while the dialog is open, in the template and in the dialog.
     *
     * @param {HTMLElement} input
     * @returns {HTMLElement|null}
     */
    static controlled(input) {
        const id = input.getAttribute('aria-controls');
        if (!id) {
            return null;
        }

        const scope = input.closest('[data-eg-events-batch]') || document;
        return Array.from(scope.querySelectorAll('input, select')).find(element => element.id === id) || null;
    }

    /**
     * Hands the event to the function the page which opened the picker named - only a function of
     * the event field (jSelectEvent_<id of the field>, as Events\HtmlView::PICK_FUNCTION_PATTERN),
     * and only when that page has it.
     *
     * @param {HTMLElement} button
     * @param {Window} parentWindow
     * @returns {boolean} whether the event was handed over
     */
    static pick(button, parentWindow) {
        const holder = button.closest('[data-eg-pick-function]');
        const name = holder ? holder.getAttribute('data-eg-pick-function') : '';

        if (!parentWindow || !/^jSelectEvent\w*$/.test(name) || typeof parentWindow[name] !== 'function') {
            return false;
        }

        parentWindow[name](button.getAttribute('data-eg-folder'), button.getAttribute('data-eg-title'));
        return true;
    }
}

document.addEventListener('DOMContentLoaded', () => EventList.init());
