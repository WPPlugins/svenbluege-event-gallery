import '../../backend/js/LocalizableText.js';
import LanguageSwitcher from '../../backend/js/LanguageSwitcher.js';
import EventForm from '../../backend/js/EventForm.js';

/**
 * The scripts of the form of an event in the dashboard of WordPress, a chunk of the bundle of the
 * screens which only the event screen loads (architecture/wordpress-backend-view.md, "What a page
 * loads"): the texts per language - the inputs of a localizable text, the editors of a
 * localizable editor, written into their field as JSON when the form is sent - and the source and
 * the format set of the form (EventForm.js). The chunk arrives after the page was parsed, so the
 * texts per language start here, as they start on Joomla after the page is loaded.
 *
 * @param {Element[]} forms the forms of an event on the page
 * @returns {Element[]}
 */
export function mount(forms) {
    document.dispatchEvent(new Event('eventgallery.localizableContentLoaded', { bubbles: true, cancelable: true }));
    LanguageSwitcher.init();
    EventForm.init();

    return forms;
}
