/**
 * The address blocks of the change page of the checkout (snippets/checkout/change_address.php).
 *
 * The shipping method decides which block the buyer fills in: a method which needs an address
 * (data-needs-address-data="true") shows the block with the billing address and the choice of a
 * different shipping address, a download the block with the name only. The choice between one
 * and two addresses shows the shipping address. A block or a fieldset which is not in use is
 * hidden and disabled: a disabled fieldset disables every control in it - inputs, selects and
 * text areas -, so the browser neither checks nor sends them.
 *
 * Every decision is taken from the state of the radios (`checked`), never from their attributes,
 * and on `change`, which the keyboard fires as well as the pointer. Until 7.0.0 the script read
 * the attribute of the "use the billing address" radio, which only says what the page started
 * with: a buyer who chose a different shipping address and then another shipping method saw the
 * shipping address vanish while the choice stayed, and the submit failed on fields they could not
 * see (SHOP-4).
 */

export const WITH_ADDRESS_SELECTOR = '.eventgallery-checkout-form-with-address';
export const WITHOUT_ADDRESS_SELECTOR = '.eventgallery-checkout-form-without-address';
export const SHIPPING_ADDRESS_SELECTOR = '.shipping-address-fieldset';
export const DIFFERENT_ADDRESS_ID = 'shiptodifferentaddress-true';

function setInUse(element, inUse) {
    if (!element) {
        return;
    }
    element.hidden = !inUse;
    if (element.tagName === 'FIELDSET') {
        element.disabled = !inUse;
    }
    element.querySelectorAll('fieldset').forEach((fieldset) => {
        fieldset.disabled = !inUse;
    });
}

/**
 * Shows the blocks the shipping method and the address choice ask for, and hides and disables
 * the others.
 *
 * @param {ParentNode} root the change page, the document by default
 */
export function updateAddressForms(root = document) {
    const methods = root.querySelectorAll('input[name=shippingid]');
    const chosen = root.querySelector('input[name=shippingid]:checked');

    // no shipping method at all: there is nothing an address would be for
    const needsAddress = methods.length > 0 && (!chosen || chosen.dataset.needsAddressData !== 'false');
    const needsName = methods.length > 0 && !needsAddress;

    root.querySelectorAll(WITH_ADDRESS_SELECTOR).forEach((block) => setInUse(block, needsAddress));
    root.querySelectorAll(WITHOUT_ADDRESS_SELECTOR).forEach((block) => setInUse(block, needsName));

    const different = root.querySelector('#' + DIFFERENT_ADDRESS_ID);
    root.querySelectorAll(SHIPPING_ADDRESS_SELECTOR).forEach((fieldset) => {
        setInUse(fieldset, needsAddress && !!different && different.checked);
    });
}

/**
 * Binds the change page: every change of the shipping method or of the address choice updates
 * the blocks. A page whose shipping method is not chosen yet gets the first one, as before.
 *
 * @param {Document} doc
 */
export function bindAddressForms(doc = document) {
    const methods = doc.querySelectorAll('input[name=shippingid]');
    if (methods.length > 0 && !doc.querySelector('input[name=shippingid]:checked')) {
        // a click, so the card of the method is marked as well (change_method.js)
        methods[0].click();
    }

    doc.addEventListener('change', (e) => {
        const target = e.target;
        if (target instanceof HTMLInputElement && (target.name === 'shippingid' || target.name === 'shiptodifferentaddress')) {
            updateAddressForms(doc);
        }
    });

    updateAddressForms(doc);
}

document.addEventListener('DOMContentLoaded', () => {
    if (document.querySelector(WITH_ADDRESS_SELECTOR + ', ' + WITHOUT_ADDRESS_SELECTOR)) {
        bindAddressForms(document);
    }
});
