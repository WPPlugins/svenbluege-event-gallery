/**
 * The country and the state of an address on the change page of the checkout.
 *
 * The state select of the server holds the states of every country as optgroups (its ids end
 * with the code of the country, `<state id>_<code>`; `<state id>_nocountry` holds the empty
 * choice), which is what a browser without this script shows. The script reads them once and
 * fills the select with the empty choice and the states of the chosen country only, whenever the
 * country changes: hiding optgroups does not work in Safari on iOS, which shows a hidden optgroup
 * all the same. A country without states hides the whole field and disables the select, so it is
 * neither shown nor sent; the server does not ask for a state there either
 * (CheckoutModel::getAddressForm()).
 *
 * The country select is found by its id `<prefix>_country`, the state select as
 * `<prefix>_state`. Until 7.0.0 the country field printed an inline script per select which
 * fired `checkout-address-country-changed`; the event is still fired for a script of a site.
 */

export const COUNTRY_SELECTOR = 'select[id$="_country"]';
export const FIELD_SELECTOR = '.eg-field';
export const COUNTRY_CHANGED_EVENT = 'checkout-address-country-changed';

/**
 * Reads the states the server printed into the select.
 *
 * @param {HTMLSelectElement} stateField
 * @returns {{empty: {value: string, text: string}[], byCountry: Object<string, {value: string, text: string}[]>}}
 */
export function readStates(stateField) {
    const prefix = stateField.id + '_';
    const result = {empty: [], byCountry: {}};
    const toOption = (option) => ({value: option.value, text: option.textContent});

    Array.from(stateField.querySelectorAll('optgroup')).forEach((group) => {
        const code = group.id.startsWith(prefix) ? group.id.substring(prefix.length) : '';
        const options = Array.from(group.querySelectorAll('option')).map(toOption);
        if (code === 'nocountry' || code === '') {
            result.empty = result.empty.concat(options);
        } else {
            result.byCountry[code] = options;
        }
    });

    // options outside of an optgroup (an override of the field) count as the empty choice
    Array.from(stateField.children).filter((child) => child.tagName === 'OPTION').forEach((option) => {
        result.empty.push(toOption(option));
    });

    return result;
}

/**
 * Fills the state select with the states of the country, keeps the chosen state when the
 * country has it, and hides and disables the field when the country has none.
 *
 * @param {HTMLSelectElement} stateField
 * @param {{empty: {value: string, text: string}[], byCountry: Object}} states
 * @param {string} countryCode
 */
export function showStatesOf(stateField, states, countryCode) {
    const ofCountry = states.byCountry[countryCode] || [];
    const chosen = stateField.value;

    stateField.replaceChildren(...states.empty.concat(ofCountry).map((state) => {
        const option = document.createElement('option');
        option.value = state.value;
        option.textContent = state.text;
        return option;
    }));
    stateField.value = ofCountry.some((state) => state.value === chosen) ? chosen : (states.empty[0] ? states.empty[0].value : '');

    const hasStates = ofCountry.length > 0;
    const field = stateField.closest(FIELD_SELECTOR);
    if (field) {
        field.hidden = !hasStates;
    }
    stateField.disabled = !hasStates;
}

/**
 * Binds the country selects under the root to their state selects.
 *
 * @param {ParentNode} root
 */
export function bindCountries(root = document) {
    root.querySelectorAll(COUNTRY_SELECTOR).forEach((countryField) => {
        const stateField = document.getElementById(countryField.id.replace(/_country$/, '_state'));
        const states = stateField ? readStates(stateField) : null;

        const update = () => {
            if (stateField && states) {
                showStatesOf(stateField, states, countryField.value);
            }
            countryField.dispatchEvent(new CustomEvent(COUNTRY_CHANGED_EVENT, {bubbles: true}));
        };

        countryField.addEventListener('change', update);
        update();
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('checkout-form');
    if (form) {
        bindCountries(form);
    }
});
