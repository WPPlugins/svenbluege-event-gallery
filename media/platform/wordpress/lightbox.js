// the styles of the lightbox: on Joomla they are part of the stylesheet of the backend; the
// stylesheet of the screens of WordPress is scoped below the wrapper of a screen, and the lightbox
// opens at the end of the body - so they come with this chunk, on a screen with a thumbnail of the
// lightbox only
import 'photoswipe/style.css';

/**
 * The lightbox of the image list and of the image form in the dashboard of WordPress, a chunk of
 * the bundle of the screens which a screen with a thumbnail of the lightbox (a[data-eg-lightbox])
 * loads: the lightbox of the backend of the component (BackendLightbox.js) with its styles
 * (architecture/wordpress-backend-view.md, "What a page loads").
 */
export { mount } from '../../backend/js/BackendLightbox.js';
