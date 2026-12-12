import PhotoSwipeGallery from '../../frontend/js/photoswipe/PhotoSwipeGallery';

/**
 * The chunk of the lightbox of the backend (EventgalleryBehavior.js loads it on a page with a
 * thumbnail of the lightbox, a[data-eg-lightbox]: the image list and the image form). Its
 * styles are part of backend.css.
 *
 * One click listener of the document opens the lightbox, as in the frontend
 * (PhotoSwipeGallery.onDocumentClick()): a row which the image list puts in later needs no
 * binding. A page with a tag of the content plugin loads the frontend bundle as well, whose
 * lightbox is there already and takes the clicks.
 *
 * @return {PhotoSwipeGallery} the lightbox of the page
 */
export function mount() {
    const Eventgallery = window.Eventgallery = window.Eventgallery || {};
    if (Eventgallery.lightbox) {
        return Eventgallery.lightbox;
    }

    const lightbox = new PhotoSwipeGallery();
    Eventgallery.lightbox = lightbox;
    document.addEventListener('click', (e) => lightbox.onDocumentClick(e));
    // the texts, and an address which names a slide opens it
    lightbox.initPhotoSwipe();

    return lightbox;
}
