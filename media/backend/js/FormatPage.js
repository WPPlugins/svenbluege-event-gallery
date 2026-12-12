/**
 * The page of one format (admin/tmpl/imagetype/default.php).
 *
 * - Price Type and Price Scope ([data-eg-quantity-rules]) only matter for quantity prices, so they
 *   are shown only while the quantity price editor holds at least one row. The editor
 *   (media/backend/vue/scalepriceeditor) fires "change" on its hidden input jform[scaleprice]
 *   after every change; the page renders the fields hidden when the stored format has none.
 * - "How buyers see it" ([data-eg-format-preview]) shows two lines which follow the fields: the row
 *   of the format dialog ("display name – description – price") and the line of the format select
 *   in the cart ("display name (price)"), with the group the format appears under. The page writes
 *   the texts, the language of the texts and how money is written as JSON into the attribute
 *   data-eg-format-preview-data of the holder [data-eg-format-preview].
 *
 * See documentation_internal/concepts/format-screens.md, "The format page".
 */
import { sprintf } from './Sprintf.js';

/**
 * Whether the JSON of the quantity price editor holds at least one quantity price.
 *
 * @param {string|null|undefined} value the value of jform[scaleprice]
 * @returns {boolean}
 */
export function hasQuantityPrices(value) {
    try {
        const rows = JSON.parse(value || '[]');
        return Array.isArray(rows) && rows.length > 0;
    } catch (e) {
        return false;
    }
}

/**
 * An amount the way Money::__toString() writes it: two decimals with the separators of the
 * language, and the currency symbol where the language's money format puts it ("%2$s %1$s").
 *
 * @param {string|number} value the price as typed
 * @param {{format: string, symbol: string, decimals: string, thousands: string}} money
 * @returns {string|null} null when the value is no number
 */
export function formatMoney(value, money) {
    if (value === null || value === undefined || String(value).trim() === '') {
        return null;
    }
    const amount = Number(String(value).trim());
    if (!Number.isFinite(amount)) {
        return null;
    }
    const [whole, fraction] = Math.abs(amount).toFixed(2).split('.');
    const grouped = whole.replace(/\B(?=(\d{3})+(?!\d))/g, money.thousands ?? ',');
    const text = (amount < 0 ? '-' : '') + grouped + (money.decimals ?? '.') + fraction;
    return sprintf(money.format || '%2$s %1$s', money.symbol || '', text).trim();
}

/**
 * The text of a description as buyers read it: without the HTML tags an editor may have left.
 *
 * @param {string} html
 * @returns {string}
 */
export function plainText(html) {
    return String(html ?? '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
}

export default class FormatPage {

    static init() {
        document.querySelectorAll('[data-eg-format-page]').forEach(form => new FormatPage(form));
    }

    /**
     * @param {HTMLFormElement} form
     */
    constructor(form) {
        this.form = form;
        const holder = form.querySelector('[data-eg-format-preview-data]');
        let data = {};
        try {
            data = JSON.parse(holder ? holder.getAttribute('data-eg-format-preview-data') || '{}' : '{}') || {};
        } catch (e) {
            data = {};
        }
        this.texts = data.texts || {};
        this.language = data.language || '';
        this.money = data.money || {format: '%2$s %1$s', symbol: '', decimals: '.', thousands: ','};
        this.preview = form.querySelector('[data-eg-format-preview]');

        this.renderRules();
        this.renderPreview();

        // the quantity price editor fires "change" on its hidden input; the fields "input" and "change"
        form.addEventListener('change', event => {
            if (event.target && event.target.name === 'jform[scaleprice]') {
                this.renderRules();
            }
            this.renderPreview();
        });
        form.addEventListener('input', () => this.renderPreview());
    }

    t(key, ...args) {
        return sprintf(this.texts[key] ?? key, ...args);
    }

    renderRules() {
        const input = this.form.querySelector('input[name="jform[scaleprice]"]');
        const show = hasQuantityPrices(input ? input.value : '');
        this.form.querySelectorAll('[data-eg-quantity-rules]').forEach(rules => {
            rules.hidden = !show;
        });
    }

    /**
     * The text of a translatable field in the language the preview shows, else its first language.
     *
     * @param {string} id the id of the field, e.g. jform_displayname
     * @returns {string}
     */
    localized(id) {
        const inputs = Array.from(this.form.querySelectorAll('.lc_' + id));
        const input = inputs.find(field => field.getAttribute('data-tag') === this.language) || inputs[0];
        return input ? input.value.trim() : '';
    }

    /**
     * The display name of the chosen group, '' while none is chosen.
     *
     * @returns {string}
     */
    groupName() {
        const select = this.form.querySelector('select[name="jform[imagetypegroupid]"]');
        if (!select || select.value === '') {
            return '';
        }
        const option = select.options[select.selectedIndex];
        return option ? (option.getAttribute('data-eg-display-name') || option.textContent || '').trim() : '';
    }

    renderPreview() {
        if (!this.preview) {
            return;
        }
        const name = this.localized('jform_displayname');
        const description = plainText(this.localized('jform_description'));
        const priceInput = this.form.querySelector('[name="jform[price]"]');
        const price = formatMoney(priceInput ? priceInput.value : '', this.money);
        const group = this.groupName();

        const nameText = name !== '' ? name : this.t('noName');
        const priceText = price !== null ? price : this.t('noPrice');

        this.setText('[data-eg-preview-dialog-caption]', group !== '' ? this.t('dialogCaption', group) : this.t('dialogCaptionNoGroup'));
        this.setText('[data-eg-preview-cart-caption]', group !== '' ? this.t('cartCaption', group) : this.t('cartCaptionNoGroup'));

        const dialog = this.preview.querySelector('[data-eg-preview-dialog]');
        if (dialog) {
            const strong = document.createElement('strong');
            strong.textContent = nameText;
            const parts = [description, priceText].filter(part => part !== '');
            dialog.replaceChildren(strong, document.createTextNode(parts.map(part => ' – ' + part).join('')));
        }
        this.setText('[data-eg-preview-cart]', this.t('cartLine', nameText, priceText));
    }

    setText(selector, text) {
        const element = this.preview.querySelector(selector);
        if (element) {
            element.textContent = text;
        }
    }
}

document.addEventListener('DOMContentLoaded', () => FormatPage.init());
