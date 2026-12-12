/**
 * The bundle of the screens of the WordPress plugin in the dashboard (architecture/frontend.md,
 * "Bundles"): the backend host with the adapter of WordPress, which also does what Joomla's own
 * scripts do on a screen (the toolbar, the list, showon, the picker of the media), the scripts of
 * the core the screens of the plugin show, the Vue apps of the tools as chunks, and the
 * stylesheet of the backend of WordPress. The plugin loads it on its own admin page only
 * (Admin\Screens).
 */
// the nonce and the folder of the chunks, read while the bundle runs (architecture/frontend.md, "Chunks")
import './common/js/chunks.js';
import { useBackendHost } from './backend/js/BackendHost.js';
import { WordPressBackendHost, attach } from './platform/wordpress/WordPressBackendHost.js';
import { mountWhenPresent } from './backend/js/lazyMount.js';

window.Eventgallery = window.Eventgallery || {};

useBackendHost(WordPressBackendHost);
document.addEventListener('DOMContentLoaded', () => attach(document));

// the Vue apps of the upload, Sync Database, the Thumbnail Creator and Clear Cache: each a chunk,
// loaded only on the screen which holds the element of the app; the chunks are those of the
// Joomla bundle
require('./backend/vue/uploader/index.js');
require('./backend/vue/filesync/index.js');
require('./backend/vue/thumbnailcreator/index.js');
require('./backend/vue/cacheclear/index.js');

require('./backend/js/WatermarkPreview.js');
require('./backend/js/DetailsMemory.js');
// the event list: the eye of a password, the switches of the batch dialog; the overview and the
// event list: the counter of the images without thumbnails; the system check: Copy for support
require('./backend/js/EventList.js');
require('./backend/js/MissingThumbnails.js');
require('./backend/js/CopyText.js');
// the overview: the clean-up buttons of the statistics ask before they post
require('./backend/js/ConfirmLink.js');
// the form of a new method: a change of the provider reloads the form with its fieldset
require('./backend/js/MethodForm.js');
// the event form (5-S16): the texts per language, the source and the format set - a chunk, loaded
// only on the screen of the form
mountWhenPresent('form[data-eg-event-form]', () => import(/* webpackChunkName: "backend-eventform" */ './platform/wordpress/eventForm.js'));
// the image list of an event and the image form (5-S17): the inline editor, the handle, the dialog,
// the text buttons and the texts per language - a chunk, loaded only on these two screens
mountWhenPresent('form[data-eg-files], form.eg-file-form', () => import(/* webpackChunkName: "backend-filelist" */ './platform/wordpress/fileList.js'));
// the options (5-S14): the texts per language and the breakpoint editors - a chunk, loaded only on
// the screen of the options
mountWhenPresent('form[data-eg-options-form]', () => import(/* webpackChunkName: "backend-options" */ './platform/wordpress/options.js'));
// the format page (6-S5): the quantity price editor, the Vue app of the Joomla bundle, and the page
// with its texts per language and "How buyers see it" - each a chunk, loaded only on that screen
require('./backend/vue/scalepriceeditor/index.js');
mountWhenPresent('form[data-eg-format-page]', () => import(/* webpackChunkName: "backend-formatpage" */ './platform/wordpress/formatPage.js'));
// the page of a format group (6-S6), the form of a method (6-S9) and the form of a promotion (6-S24):
// the texts per language - a chunk, loaded only on these screens
mountWhenPresent('form.eg-formatgroup-page, form.eg-method-page, form.eg-promotion-page', () => import(/* webpackChunkName: "backend-texts" */ './platform/wordpress/textsPerLanguage.js'));
// the page of a format set (6-S7): the editor of its formats - a chunk, loaded only on that screen
mountWhenPresent('form.eg-formatset-page', () => import(/* webpackChunkName: "backend-formatset" */ './platform/wordpress/formatSetPage.js'));
// the form of an order status (6-S10): the texts per language and the preview of the status - a
// chunk, loaded only on that screen
mountWhenPresent('form.eg-orderstatus-page', () => import(/* webpackChunkName: "backend-orderstatus" */ './platform/wordpress/orderStatusPage.js'));
// the form of an email template (6-S15): the preview, and the questions before Send test mail and
// Load Default - a chunk, loaded only on that screen
mountWhenPresent('[data-eg-mailpreview]', () => import(/* webpackChunkName: "backend-emailtemplate" */ './platform/wordpress/emailTemplatePage.js'));
// the S3 accounts are a unit of the paid plugin and load a script of their own, an entry of the
// build which the free zip does not hold (Admin\S3AccountScreens, decisions/wordpress-edition.md)
// the rows of a subform (6-S24: the rules and the codes of a promotion): add and remove a row - a
// chunk, loaded only on a screen with a subform
mountWhenPresent('joomla-field-subform', () => import(/* webpackChunkName: "backend-subforms" */ './platform/wordpress/subforms.js'));
// the order list (6-S11): the quick status change - a chunk, loaded only on that screen
mountWhenPresent('form[data-eg-orders]', () => import(/* webpackChunkName: "backend-orderlist" */ './platform/wordpress/orderList.js'));
// the sales statistics (6-S27): the dialog of the sold images - a chunk, loaded only on that screen
mountWhenPresent('[data-eg-stats]', () => import(/* webpackChunkName: "backend-salesstatistics" */ './platform/wordpress/salesStatistics.js'));
// the lightbox of a thumbnail of the image list and of the image form, with its styles
mountWhenPresent('a[data-eg-lightbox]', () => import(/* webpackChunkName: "backend-wordpress-lightbox" */ './platform/wordpress/lightbox.js'));

require('./platform/wordpress/backend.scss');
