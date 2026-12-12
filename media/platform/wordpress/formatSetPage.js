import FormatSetEditor from '../../backend/js/FormatSetEditor.js';

/**
 * The scripts of the page of a format set in the dashboard of WordPress, a chunk of the bundle of
 * the screens which only the set page loads (architecture/wordpress-backend-view.md, "What a page
 * loads"): the editor of the formats of the set, which replaces the plain fields and fills "How
 * buyers see it". The chunk arrives after the page was parsed, so the editor starts here, as it
 * starts on Joomla after the page is loaded; the listener of FormatSetEditor.js for that moment
 * never fires here.
 *
 * @param {Element[]} forms the form of a format set on the page
 * @returns {Element[]}
 */
export function mount(forms) {
    FormatSetEditor.init();

    return forms;
}
