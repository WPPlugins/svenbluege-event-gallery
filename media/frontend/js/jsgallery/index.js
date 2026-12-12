import {JSGallery2} from "./EventgalleryJSGallery2";

/** @type {{element: HTMLElement, gallery: JSGallery2}[]} the galleries of the page */
let started = [];

/**
 * Starts a gallery for every inline gallery of the page (.ajaxpaging) which has none yet: at
 * DOMContentLoaded, and again whenever a script says images were added (the block editor, which
 * renders the preview of a block after the page). A gallery whose root left the page (the preview
 * which was rendered again) is destroyed first, so no listener of it outlives its markup.
 *
 * Every gallery writes the selected image into the hash of the address so it can be linked to: the
 * first gallery of the page as `imageno`, as every deep link so far, the next ones as `imageno2`,
 * `imageno3` ... in the order of the page, so two galleries on one page keep two images.
 */
const startGalleries = () => {
    started = started.filter(({element, gallery}) => {
        if (element.isConnected) {
            return true;
        }
        gallery.destroy();
        return false;
    });

    document.querySelectorAll('.ajaxpaging').forEach((galleryElement, index) => {
        if (started.some(({element}) => element === galleryElement)) {
            return;
        }
        started.push({element: galleryElement, gallery: new JSGallery2(
            galleryElement,
            galleryElement.querySelectorAll('.ajax-thumbnail-container'),
            galleryElement.querySelector('.bigimageContainer'),
            galleryElement.querySelector('.pageContainer'),
            {
                'countHandle': galleryElement.querySelector('.eg-pagination__list'),
                'titleTarget': '.bigImageDescription',
                'hashParameter': index === 0 ? 'imageno' : 'imageno' + (index + 1),
                'showSocialMediaButton': galleryElement.getAttribute('data-showSocialMediaButton')=='true',
                'showCartButton': galleryElement.getAttribute('data-showCartButton')=='true',
                'showCartConnector': galleryElement.getAttribute('data-showCartConnector')=='true',
                'cartConnectorLinkRel': galleryElement.getAttribute('data-cartConnectorLinkRel'),
                'maxHeight': parseInt(galleryElement.getAttribute('data-maxHeight'), 10) || 280
            })});
    });
};

document.addEventListener('DOMContentLoaded', startGalleries);
document.addEventListener('eventgallery-images-added', startGalleries);
