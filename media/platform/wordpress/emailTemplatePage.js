import { init } from '../../backend/js/EmailTemplatePreview.js';

/**
 * The script of the form of an email template in the dashboard of WordPress, a chunk of the bundle
 * of the screens which only that form loads (architecture/wordpress-backend-view.md, "What a page
 * loads"): the preview, and the questions before Send test mail and Load Default. The chunk
 * arrives after the page was parsed, so the preview starts here; the listener of
 * EmailTemplatePreview.js for that moment never fires here.
 *
 * @param {Element[]} cards the preview cards on the page ([data-eg-mailpreview])
 * @returns {Array<{refresh: function(): Promise<void>}|null>}
 */
export function mount(cards) {
    return cards.map((card) => init(/** @type {HTMLElement} */ (card)));
}
