import '../../backend/js/LocalizableText.js';
import LanguageSwitcher from '../../backend/js/LanguageSwitcher.js';

/**
 * The texts per language of the page of a format group, of the form of a payment method, a
 * shipping method or a surcharge and of the form of a promotion in the dashboard of WordPress, a chunk of the bundle of the
 * screens which only these pages load (architecture/wordpress-backend-view.md, "What a page
 * loads"): the inputs of a localizable text, written into their field as JSON when the form is
 * sent. Without them a typed text never reaches the field: the save refuses an empty required
 * display name or keeps the old one. The chunk arrives after the page was parsed, so the texts
 * start here, as they start on Joomla after the page is loaded.
 *
 * @param {Element[]} forms the form of the page
 * @returns {Element[]}
 */
export function mount(forms) {
    document.dispatchEvent(new Event('eventgallery.localizableContentLoaded', { bubbles: true, cancelable: true }));
    LanguageSwitcher.init();

    return forms;
}
