import SalesStatistics from '../../backend/js/SalesStatistics.js';

/**
 * The script of the sales statistics in the dashboard of WordPress, a chunk of the bundle of the
 * screens which only that page loads (architecture/wordpress-backend-view.md, "What a page loads"):
 * the dialog "Sold images" (SalesStatistics.js), which asks the route of the REST API the page
 * printed (Rest\SalesStatisticsRoute). The chunk arrives after the page was parsed, so it starts
 * here; the listener of SalesStatistics.js for that moment never fires here.
 *
 * @param {Element[]} pages the element of the page with data-eg-stats
 * @returns {Element[]}
 */
export function mount(pages) {
    SalesStatistics.init();

    return pages;
}
