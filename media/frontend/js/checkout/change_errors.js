/**
 * The change page of the checkout after a save which the server refused: every field it refused
 * carries aria-invalid and says below itself what is wrong (snippets/form/field.php). The focus
 * moves to the first of them which the buyer can reach, so the keyboard, a screen reader and the
 * screen of a phone start where something has to be done - not at the top of a long page.
 */
export const INVALID_SELECTOR = '#checkout-form [aria-invalid="true"]';

/**
 * @param {ParentNode} root
 * @returns {HTMLElement|null} the control which got the focus
 */
export function focusFirstInvalidField(root = document) {
    const control = Array.from(root.querySelectorAll(INVALID_SELECTOR))
        .find((element) => !element.disabled && !element.closest('[hidden]'));
    if (!control) {
        return null;
    }
    control.focus({preventScroll: true});
    if (typeof control.scrollIntoView === 'function') {
        control.scrollIntoView({block: 'center'});
    }
    return control;
}

document.addEventListener('DOMContentLoaded', () => {
    // after the blocks of the address are switched (change_address.js), so a hidden field is skipped
    window.setTimeout(() => focusFirstInvalidField(document), 0);
});
