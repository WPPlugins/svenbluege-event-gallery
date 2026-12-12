import '../../backend/js/LocalizableText.js';
import LanguageSwitcher from '../../backend/js/LanguageSwitcher.js';
import BreakpointEditor from '../../backend/js/BreakpointEditor.js';
import LayoutPicker from '../../backend/js/LayoutPicker.js';

/**
 * The scripts of the options in the dashboard of WordPress, a chunk of the bundle of the screens
 * which only the options screen loads (architecture/wordpress-backend.md, "The options"): the
 * texts per language - the inputs of a localizable text, written into their field as JSON when
 * the form is sent - and the breakpoint editors and the pictures of the layouts of the tab
 * Layouts. The tabs and showon are the
 * host's. The chunk arrives after the page was parsed, so the parts start here, as they start on
 * Joomla after the page is loaded.
 *
 * @param {Element[]} forms the form of the options on the page
 * @returns {Element[]}
 */
export function mount(forms) {
    document.dispatchEvent(new Event('eventgallery.localizableContentLoaded', { bubbles: true, cancelable: true }));
    LanguageSwitcher.init();
    BreakpointEditor.init();
    LayoutPicker.init();

    return forms;
}
