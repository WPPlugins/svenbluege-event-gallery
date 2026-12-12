/**
 * The provider of a new payment method, shipping method or surcharge (admin/src/Field/MethodsclassField.php):
 *
 *   <select data-eg-method-provider data-eg-reload-task="paymentmethod.reload">...</select>
 *
 * A change posts the form with the reload task and without checking the required fields - the
 * name may still be empty -, so that the form comes back with the fields of the chosen provider
 * and everything entered so far (Joomla's FormController::reload(), MethodModel::getForm()). The
 * backend host posts it (submitTask() with {check: false}).
 * See documentation_internal/concepts/method-screens.md, "The form".
 */
import { backendHost } from './BackendHost.js';

export default class MethodForm {

    /**
     * @param {Document|HTMLElement} root
     */
    static init(root = document) {
        root.addEventListener('change', event => MethodForm.onChange(event));
    }

    /**
     * @param {Event} event
     * @returns {boolean} whether the form was posted
     */
    static onChange(event) {
        const target = event.target;
        if (!target || !target.closest) {
            return false;
        }

        const select = target.closest('[data-eg-method-provider]');
        if (!select) {
            return false;
        }

        const task = select.getAttribute('data-eg-reload-task');
        if (!task || !select.form) {
            return false;
        }

        backendHost().submitTask(task, { check: false });
        return true;
    }
}

document.addEventListener('DOMContentLoaded', () => MethodForm.init());
