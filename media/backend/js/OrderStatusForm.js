/**
 * The form of an order status (admin/tmpl/orderstatus/default.php).
 *
 * The preview shows the status as the order screens do - a dot in its colour and the display name:
 *
 *   <p data-eg-orderstatus-preview data-eg-name-field="jform_displayname"
 *      data-eg-color-field="jform_highlightcolor" data-eg-fallback-color="#3d7a4c">
 *     <span class="eg-status-dot" data-eg-orderstatus-preview-dot></span>
 *     <strong data-eg-orderstatus-preview-name>Paid</strong>
 *   </p>
 *
 * and follows the fields while they change: the name in the default language of the language
 * switcher (the inputs with the class lc_<field id> and data-tag), the colour of the colour field
 * or, while it is empty or no hex colour, the colour the page started with (a suggested one).
 *
 * "Make this the default" posts a small form of its own and leaves the page; with changes which are
 * not saved yet it asks first (data-eg-unsaved). See
 * documentation_internal/concepts/order-screens.md, "The form of an order status".
 */
export default class OrderStatusForm {

    /**
     * @param {HTMLFormElement} form
     * @param {HTMLElement|null} preview
     */
    constructor(form, preview) {
        this.form = form;
        this.preview = preview;
        this.dirty = false;
    }

    /**
     * @param {Document} root
     * @returns {OrderStatusForm|null}
     */
    static init(root = document) {
        const form = root.querySelector('form.eg-orderstatus-page');
        if (!form) {
            return null;
        }

        const page = new OrderStatusForm(form, form.querySelector('[data-eg-orderstatus-preview]'));
        form.addEventListener('input', () => page.changed());
        form.addEventListener('change', () => page.changed());
        root.addEventListener('click', event => page.onClick(event));
        page.update();
        return page;
    }

    changed() {
        this.dirty = true;
        this.update();
    }

    /**
     * @param {MouseEvent} event
     */
    onClick(event) {
        // a page which replaced its form (a test, a form loaded anew) leaves this one behind
        if (!this.form.isConnected) {
            return;
        }
        const button = event.target && event.target.closest ? event.target.closest('[data-eg-make-default][data-eg-unsaved]') : null;
        if (button && this.dirty && !window.confirm(button.getAttribute('data-eg-unsaved') || '')) {
            event.preventDefault();
        }
    }

    update() {
        if (!this.preview) {
            return;
        }

        const name = this.name();
        const label = this.preview.querySelector('[data-eg-orderstatus-preview-name]');
        if (label && name !== '') {
            label.textContent = name;
        }

        const dot = this.preview.querySelector('[data-eg-orderstatus-preview-dot]');
        if (dot) {
            const color = this.color();
            if (color === '') {
                dot.style.removeProperty('--eg-order-status-color');
            } else {
                dot.style.setProperty('--eg-order-status-color', color);
            }
        }
    }

    /**
     * The display name in the default language, else the first language with a text.
     *
     * @returns {string}
     */
    name() {
        const field = this.preview.getAttribute('data-eg-name-field');
        const inputs = Array.from(this.form.querySelectorAll('.lc_' + field));
        const switcher = inputs.length ? inputs[0].closest('[data-eg-langswitch]') : null;
        const tag = switcher ? switcher.getAttribute('data-eg-langswitch-default') : null;

        const own = inputs.find(input => input.getAttribute('data-tag') === tag);
        const text = own && own.value.trim() !== '' ? own.value : (inputs.find(input => input.value.trim() !== '') || {value: ''}).value;

        return text.trim();
    }

    /**
     * @returns {string} a hex colour or an empty string
     */
    color() {
        const field = this.form.querySelector('#' + this.preview.getAttribute('data-eg-color-field'));
        const value = field ? field.value.trim() : '';
        if (/^#([0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})$/i.test(value)) {
            return value;
        }

        return this.preview.getAttribute('data-eg-fallback-color') || '';
    }
}

document.addEventListener('DOMContentLoaded', () => OrderStatusForm.init());
