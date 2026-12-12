/**
 * The preview card of the watermark form (admin/tmpl/watermark/default.php):
 *
 *   <div data-eg-watermark-preview-card data-eg-preview-task="<url of watermark.preview>"
 *        data-eg-preview-error="The preview could not be updated.">
 *     <img data-eg-watermark-preview="landscape"> <img data-eg-watermark-preview="portrait">
 *     <p aria-live="polite" data-eg-watermark-preview-status></p>
 *   </div>
 *
 * While the fields of the form change, it posts them - with the form token, without the task
 * field of the form - to the preview task once per sample and shows the pictures the server
 * renders, a moment after the last change. The page loads with the preview of the saved watermark.
 * See documentation_internal/concepts/watermarks.md, "The form".
 */
export default class WatermarkPreview {

    /**
     * @param {HTMLElement} card
     * @param {HTMLFormElement} form
     * @param {number} [delay] milliseconds after the last change
     */
    constructor(card, form, delay = 400) {
        this.card = card;
        this.form = form;
        this.delay = delay;
        this.timer = null;
    }

    /**
     * @param {Document|HTMLElement} root
     * @returns {WatermarkPreview|null}
     */
    static init(root = document) {
        const card = root.querySelector('[data-eg-watermark-preview-card]');
        const form = card ? card.closest('form') : null;
        if (!card || !form) {
            return null;
        }

        const preview = new WatermarkPreview(card, form);
        form.addEventListener('input', () => preview.schedule());
        form.addEventListener('change', () => preview.schedule());
        return preview;
    }

    schedule() {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.refresh(), this.delay);
    }

    /**
     * @returns {Promise<void>}
     */
    refresh() {
        const task = this.card.getAttribute('data-eg-preview-task');
        const images = Array.from(this.card.querySelectorAll('[data-eg-watermark-preview]'));

        return Promise.all(images.map(image => this.load(task, image)))
            .then(() => this.status(''), () => this.status(this.card.getAttribute('data-eg-preview-error') || ''));
    }

    /**
     * @param {string} task
     * @param {HTMLImageElement} image
     * @returns {Promise<void>}
     */
    load(task, image) {
        const data = new FormData(this.form);
        // the task of the form would win over the one of the address
        data.delete('task');

        return fetch(task + '&mode=' + image.getAttribute('data-eg-watermark-preview'), {
            method: 'POST',
            credentials: 'same-origin',
            body: data,
        })
            .then(response => {
                const type = response.headers.get('content-type') || '';
                if (!response.ok || type.indexOf('image/') !== 0) {
                    throw new Error(String(response.status));
                }
                return response.blob();
            })
            .then(blob => {
                const previous = image.getAttribute('data-eg-object-url');
                const url = URL.createObjectURL(blob);
                image.src = url;
                image.setAttribute('data-eg-object-url', url);
                if (previous) {
                    URL.revokeObjectURL(previous);
                }
            });
    }

    /**
     * @param {string} text
     */
    status(text) {
        const status = this.card.querySelector('[data-eg-watermark-preview-status]');
        if (status) {
            status.textContent = text;
        }
    }
}

document.addEventListener('DOMContentLoaded', () => WatermarkPreview.init());
