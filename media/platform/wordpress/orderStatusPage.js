import '../../backend/js/LocalizableText.js';
import LanguageSwitcher from '../../backend/js/LanguageSwitcher.js';
import OrderStatusForm from '../../backend/js/OrderStatusForm.js';

/**
 * The scripts of the form of an order status in the dashboard of WordPress, a chunk of the bundle
 * of the screens which only that form loads (architecture/wordpress-backend-view.md, "What a page
 * loads"): the texts per language of the display name and the description, and the preview of
 * the status, which follows the fields and asks before "Make this the default" leaves changes which
 * are not saved. The chunk arrives after the page was parsed, so both start here, as they start on
 * Joomla after the page is loaded; the listener of OrderStatusForm.js for that moment never fires
 * here.
 *
 * @param {Element[]} forms the form of the order status on the page
 * @returns {Element[]}
 */
export function mount(forms) {
    document.dispatchEvent(new Event('eventgallery.localizableContentLoaded', { bubbles: true, cancelable: true }));
    LanguageSwitcher.init();
    OrderStatusForm.init();

    return forms;
}
