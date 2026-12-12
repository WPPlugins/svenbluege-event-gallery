import OrderQuickEdit from '../../backend/js/OrderQuickEdit.js';

/**
 * The scripts of the order list in the dashboard of WordPress, a chunk of the bundle of the screens
 * which only that list loads (architecture/wordpress-backend-view.md, "What a page loads"): the
 * quick status change (OrderQuickEdit.js), whose pencil opens the form of an order below its row
 * and whose save asks the routes of the editor. The chunk arrives after the page was parsed, so it
 * starts here, as it starts on Joomla after the page is loaded; the listener of OrderQuickEdit.js
 * for that moment never fires here.
 *
 * @param {Element[]} forms the form of the order list on the page
 * @returns {Element[]}
 */
export function mount(forms) {
    OrderQuickEdit.init();

    return forms;
}
