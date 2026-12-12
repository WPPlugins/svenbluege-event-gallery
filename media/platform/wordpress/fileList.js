import '../../backend/js/LocalizableText.js';
import LanguageSwitcher from '../../backend/js/LanguageSwitcher.js';
import FileList from '../../backend/js/FileList.js';

/**
 * The scripts of the image list of an event and of the image form in the dashboard of WordPress, a
 * chunk of the bundle of the screens which only these two screens load
 * (architecture/wordpress-backend-view.md, "What a page loads"): the list itself (FileList.js: the
 * inline editor, the handle, the dialog "Number the images", the text buttons, the placeholder of
 * a missing thumbnail) and the texts per language - the inputs of a localizable text, written into
 * their field as JSON when the form is sent - of the image form and of the inline editor, which
 * FileList.js wires when the editor is loaded into its row. The chunk arrives after the page was
 * parsed, so the texts and the list start here, as they start on Joomla after the page is loaded.
 *
 * @param {Element[]} forms the image list or the image form on the page
 * @returns {Element[]}
 */
export function mount(forms) {
    document.dispatchEvent(new Event('eventgallery.localizableContentLoaded', { bubbles: true, cancelable: true }));
    LanguageSwitcher.init();
    FileList.init();

    return forms;
}
