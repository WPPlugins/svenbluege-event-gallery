/**
 * A link or a button which deletes something asks first.
 *
 * Some links of the back end are plain GET links which remove rows - the clean-up links of
 * the statistics card on Joomla, say. On WordPress the same clean-ups are small forms whose
 * submit button posts the task. A click on them is final, so the template marks them and this
 * asks before the browser follows the link or posts the form:
 *
 *   <a href="..." data-eg-confirm="Remove all carts nobody touched for 30 days?">...</a>
 *   <button type="submit" data-eg-confirm="Remove all carts nobody touched for 30 days?">...</button>
 *
 * A question which is answered with no cancels the click: the browser follows nothing and posts
 * nothing.
 *
 * The native dialog is used on purpose: it exists in every browser and every Joomla version
 * the component supports, and a screen reader announces it without any help.
 */
export default class ConfirmLink {

    /**
     * @param {ParentNode} root
     */
    static init(root = document) {
        root.querySelectorAll('[data-eg-confirm]').forEach(element => {
            element.addEventListener('click', ConfirmLink.ask);
        });
    }

    /**
     * @param {MouseEvent} event
     */
    static ask(event) {
        const element = /** @type {HTMLElement} */ (event.currentTarget);
        const question = element.getAttribute('data-eg-confirm');

        if (question && !window.confirm(question)) {
            event.preventDefault();
        }
    }
}

document.addEventListener('DOMContentLoaded', () => ConfirmLink.init());
