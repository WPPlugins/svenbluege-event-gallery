import InlineRowEditor from './InlineRowEditor.js';

/**
 * The quick status change of the order list (admin/tmpl/orders/default.php), on the editor row of
 * InlineRowEditor.js.
 *
 * The status cell of a row holds the statuses and a button:
 *
 *   <div data-eg-order-quickedit-status>...</div>
 *   <button data-eg-order-quickedit-open="<url of the form>" aria-controls="<id>" aria-expanded="false"
 *           data-eg-order-quickedit-loading="Loading …" data-eg-order-quickedit-error="...">Change</button>
 *
 * The button opens a row below the order and loads the form into it (order/edit_modal.php):
 *
 *   <div data-eg-order-quickedit-form data-action="<url to post to>" data-eg-order-token="<token>"
 *        data-eg-order-quickedit-save-error="...">
 *     fields, [data-eg-order-quickedit-save], [data-eg-order-quickedit-cancel]
 *   </div>
 *
 * Save posts the fields with task, token and tmpl. After a save the controller answers with the
 * statuses ([data-eg-order-quickedit-status], order/content_modal.php) and the messages of the save
 * ([data-eg-order-quickedit-messages]), which go to the message area of the page; after a failed
 * save it answers with the form again and the reason above it, and the row stays open.
 */
export default class OrderQuickEdit {

    static ROW = 'data-eg-order-quickedit-row';

    /**
     * @param {Document|HTMLElement} root
     */
    static init(root = document) {
        root.addEventListener('click', event => OrderQuickEdit.onClick(event));
        root.addEventListener('keydown', event => {
            if (event.key === 'Escape' && event.target.closest && event.target.closest('[' + OrderQuickEdit.ROW + ']')) {
                InlineRowEditor.close(event.target.closest('[' + OrderQuickEdit.ROW + ']'), true);
            }
        });
    }

    static onClick(event) {
        const target = event.target;
        if (!target.closest) {
            return null;
        }

        const open = target.closest('[data-eg-order-quickedit-open]');
        if (open) {
            event.preventDefault();
            return OrderQuickEdit.toggle(open);
        }

        const save = target.closest('[data-eg-order-quickedit-save]');
        if (save) {
            event.preventDefault();
            return OrderQuickEdit.save(save.closest('[' + OrderQuickEdit.ROW + ']'));
        }

        const cancel = target.closest('[data-eg-order-quickedit-cancel]');
        if (cancel) {
            event.preventDefault();
            InlineRowEditor.close(cancel.closest('[' + OrderQuickEdit.ROW + ']'), true);
        }

        return null;
    }

    /**
     * Opens the row of an order, or closes it when it is open.
     *
     * @param {HTMLElement} button
     * @returns {Promise<void>}
     */
    static toggle(button) {
        return InlineRowEditor.toggle(button, {
            url: button.getAttribute('data-eg-order-quickedit-open'),
            attribute: OrderQuickEdit.ROW,
            className: 'eg-order-quickedit-row',
            loading: button.getAttribute('data-eg-order-quickedit-loading') || '',
            error: button.getAttribute('data-eg-order-quickedit-error') || '',
        });
    }

    /**
     * Posts the form of an open row.
     *
     * @param {HTMLElement} panel the row below the order
     * @returns {Promise<void>}
     */
    static save(panel) {
        const form = panel.querySelector('[data-eg-order-quickedit-form]');

        return InlineRowEditor.post(form, InlineRowEditor.collect(form), 'order.save', form.getAttribute('data-eg-order-token'))
            .then(answer => {
                const status = answer.querySelector('[data-eg-order-quickedit-status]');

                if (status === null) {
                    // the save failed: the form again, with the reason
                    InlineRowEditor.fill(panel, answer.body.innerHTML);
                    return;
                }

                const row = panel.previousElementSibling;
                row.querySelector('[data-eg-order-quickedit-status]').innerHTML = status.innerHTML;
                InlineRowEditor.showMessages(answer, 'data-eg-order-quickedit-messages');
                InlineRowEditor.close(panel, true);
            })
            .catch(() => InlineRowEditor.showError(form, form.getAttribute('data-eg-order-quickedit-save-error') || '', true));
    }
}

document.addEventListener('DOMContentLoaded', () => OrderQuickEdit.init());
