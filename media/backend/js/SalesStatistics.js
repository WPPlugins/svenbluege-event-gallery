/**
 * The dialog "Sold images" of the sales statistics (the snippets salesstatistics/events and
 * salesstatistics/dialog of the backend).
 *
 * A button of an event
 *
 *   <button data-eg-stats-open="<folder>" data-eg-stats-title="<title of the event>">
 *
 * opens the native dialog [data-eg-stats-dialog] and loads the images of the event sold in the
 * period of the page from the URL of the page block ([data-eg-stats-url], with the token of the
 * platform) plus &folder=<folder>. The answer of the platform (SalesStatistics::dialogAnswer():
 * on Joomla SalesstatisticsController::fileSales(), on WordPress Rest\SalesStatisticsRoute) is
 * {images: [{name, thumb, link, orders, quantity, revenue}]}; every value goes into the table as
 * text, never as markup. Below md the columns Orders and Sold are hidden and a line under the name
 * says them in the words of [data-eg-stats-numbers]. The dialog says while it loads, when nothing
 * was sold and when the request failed. Escape and the close buttons close it; the focus goes back
 * to the button. See documentation_internal/concepts/sales-statistics.md.
 */
import { sprintf } from './Sprintf.js';

export default class SalesStatistics {

    /**
     * @param {HTMLElement} page the element with data-eg-stats
     * @param {HTMLDialogElement} dialog
     */
    constructor(page, dialog) {
        this.page = page;
        this.dialog = dialog;
        this.title = dialog.querySelector('[data-eg-stats-dialog-title]');
        this.status = dialog.querySelector('[data-eg-stats-dialog-status]');
        this.table = dialog.querySelector('[data-eg-stats-dialog-table]');
        this.rows = dialog.querySelector('[data-eg-stats-dialog-rows]');
        this.opener = null;
        this.request = 0;
    }

    /**
     * @param {ParentNode} root
     * @returns {SalesStatistics|null}
     */
    static init(root = document) {
        const page = root.querySelector('[data-eg-stats]');
        const dialog = root.querySelector('[data-eg-stats-dialog]');
        if (!page || !dialog) {
            return null;
        }

        const stats = new SalesStatistics(page, dialog);
        page.addEventListener('click', (event) => {
            const button = event.target.closest('[data-eg-stats-open]');
            if (button) {
                stats.open(button);
            }
        });
        dialog.addEventListener('click', (event) => {
            if (event.target.closest('[data-eg-stats-dialog-close]')) {
                stats.close();
            }
        });
        dialog.addEventListener('close', () => stats.restoreFocus());

        return stats;
    }

    /**
     * Opens the dialog for the event of the button and loads its images.
     *
     * @param {HTMLElement} button
     * @returns {Promise<void>}
     */
    open(button) {
        this.opener = button;
        this.title.textContent = button.getAttribute('data-eg-stats-title') || '';
        if (typeof this.dialog.showModal === 'function' && !this.dialog.open) {
            this.dialog.showModal();
        }

        return this.load(button.getAttribute('data-eg-stats-open') || '');
    }

    close() {
        if (typeof this.dialog.close === 'function' && this.dialog.open) {
            this.dialog.close();
        } else {
            this.restoreFocus();
        }
    }

    restoreFocus() {
        if (this.opener) {
            this.opener.focus();
            this.opener = null;
        }
    }

    /**
     * @param {string} folder
     * @returns {Promise<void>}
     */
    async load(folder) {
        const request = ++this.request;
        this.showStatus(this.word('loading'));
        this.table.hidden = true;
        this.rows.replaceChildren();

        let images;
        try {
            const url = this.page.getAttribute('data-eg-stats-url') + '&folder=' + encodeURIComponent(folder);
            const response = await fetch(url, {headers: {'Accept': 'application/json'}, credentials: 'same-origin'});
            const answer = await response.json();
            if (!response.ok || !answer || !Array.isArray(answer.images)) {
                throw new Error((answer && answer.error) || 'no images');
            }
            images = answer.images;
        } catch (e) {
            if (request === this.request) {
                this.showStatus(this.word('error'));
            }
            return;
        }

        // an answer to a dialog opened since for another event is dropped
        if (request !== this.request) {
            return;
        }

        if (images.length === 0) {
            this.showStatus(this.word('empty'));
            return;
        }

        images.forEach((image) => this.rows.appendChild(this.row(image)));
        this.table.hidden = false;
        this.showStatus('');
    }

    /**
     * @param {{name: string, thumb: string, link: string, orders: number, quantity: number, revenue: string}} image
     * @returns {HTMLTableRowElement}
     */
    row(image) {
        const tr = document.createElement('tr');

        const head = document.createElement('th');
        head.scope = 'row';
        head.className = 'eg-list-name';
        const cell = document.createElement('div');
        cell.className = 'eg-reports__image';
        if (image.thumb) {
            const img = document.createElement('img');
            img.className = 'eg-list-thumb';
            img.src = String(image.thumb);
            img.alt = '';
            img.width = 64;
            img.height = 48;
            img.loading = 'lazy';
            cell.appendChild(img);
        } else {
            const placeholder = document.createElement('span');
            placeholder.className = 'eg-list-thumb';
            placeholder.setAttribute('aria-hidden', 'true');
            cell.appendChild(placeholder);
        }
        const about = document.createElement('span');
        about.className = 'eg-reports__about';
        const name = document.createElement(image.link ? 'a' : 'span');
        name.className = 'eg-list-code eg-stats__file';
        if (image.link) {
            name.href = String(image.link);
        }
        name.textContent = String(image.name ?? '');
        // below md the columns Orders and Sold are hidden: the line under the name carries them
        const numbers = document.createElement('span');
        numbers.className = 'eg-list-muted d-md-none';
        numbers.textContent = sprintf(this.dialog.getAttribute('data-eg-stats-numbers') || '', image.orders, image.quantity);
        about.append(name, numbers);
        cell.appendChild(about);
        head.appendChild(cell);
        tr.appendChild(head);

        [image.orders, image.quantity, image.revenue].forEach((value, i) => {
            const td = document.createElement('td');
            td.className = i === 2 ? 'text-end text-nowrap' : 'd-none d-md-table-cell text-end';
            td.textContent = String(value ?? '');
            tr.appendChild(td);
        });

        return tr;
    }

    /**
     * @param {string} text
     */
    showStatus(text) {
        this.status.textContent = text;
        this.status.hidden = text === '';
    }

    /**
     * @param {string} name loading, error or empty
     * @returns {string}
     */
    word(name) {
        return this.dialog.getAttribute('data-eg-stats-' + name) || '';
    }
}

document.addEventListener('DOMContentLoaded', () => SalesStatistics.init());
