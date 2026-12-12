import '../../backend/js/LocalizableText.js';
import LanguageSwitcher from '../../backend/js/LanguageSwitcher.js';
import FormatPage from '../../backend/js/FormatPage.js';

/**
 * The scripts of the page of a format in the dashboard of WordPress, a chunk of the bundle of the
 * screens which only the format page loads (architecture/wordpress-backend-view.md, "What a page
 * loads"): the texts per language of the display name and the description - the inputs of a
 * localizable text, written into their field as JSON when the form is sent - and the page itself
 * (FormatPage.js: Price Type and Price Scope only while quantity prices exist, "How buyers see
 * it"). The quantity price editor is a chunk of its own. The chunk arrives after the page was
 * parsed, so the texts and the page start here, as they start on Joomla after the page is loaded.
 *
 * @param {Element[]} forms the form of a format on the page
 * @returns {Element[]}
 */
export function mount(forms) {
    document.dispatchEvent(new Event('eventgallery.localizableContentLoaded', { bubbles: true, cancelable: true }));
    LanguageSwitcher.init();
    FormatPage.init();

    return forms;
}
