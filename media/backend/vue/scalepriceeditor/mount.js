import { createApp } from 'vue';
import Scalepriceeditor from './Scalepriceeditor.vue';

/**
 * The chunk of the quantity price editor (index.js loads it on a page with a
 * `.scale-price-editor`, Administrator\Field\ScalepriceeditorField): the text input of the field
 * becomes the hidden input of the editor, with the same name, id and value; the texts come from
 * data-i18n, the money of the shop from data-money, the ids of the price and the price type
 * field from data-price-field and data-type-field.
 */

/**
 * @param {string|null} value the data-i18n or data-money attribute
 * @return {Object} the object, an empty object when the attribute is no JSON object
 */
export function objectOf(value) {
    try {
        const parsed = JSON.parse(value || '{}');
        return parsed !== null && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : {};
    } catch (e) {
        return {};
    }
}

/**
 * @param {Element[]} nodes every `.scale-price-editor` of the page
 */
export function mount(nodes) {
    for (const node of nodes) {
        const inputField = node.getElementsByTagName('INPUT')[0];

        createApp(Scalepriceeditor, {
            inputName: inputField.getAttribute('name'),
            inputId: inputField.getAttribute('id'),
            inputValue: inputField.getAttribute('value'),
            i18n: objectOf(node.getAttribute('data-i18n')),
            money: objectOf(node.getAttribute('data-money')),
            priceFieldId: node.getAttribute('data-price-field') || '',
            typeFieldId: node.getAttribute('data-type-field') || '',
        }).mount(node);
    }
}
