/**
 * How the two event screens let their list be ordered and narrowed.
 *
 * Sync Database and the Thumbnail Generator list the same events and want the
 * same handles on them, so the definitions live here instead of in both screens.
 * Clear Cache lists something else entirely and brings its own.
 */

/**
 * An event which is not in the database yet has no date. Whichever way the list
 * is turned, those belong at the end: a run of undated rows in the middle of a
 * chronology reads as a bug, and they are reachable through the "new events"
 * filter anyway.
 */
function byDate(newestFirst) {
    return (a, b) => {
        const left = a.date || '';
        const right = b.date || '';

        // two events on the same day, or two without one, read best by name
        if (left === right) {
            return a.label.localeCompare(b.label);
        }

        if (left === '' || right === '') {
            return left === '' ? 1 : -1;
        }

        if (newestFirst) {
            return left < right ? 1 : -1;
        }

        return left < right ? -1 : 1;
    };
}

function byLabel(aToZ) {
    return (a, b) => (aToZ ? 1 : -1) * a.label.localeCompare(b.label);
}

/**
 * @param   {Object}  i18n  the translations of the screen
 * @return  {Array}   the orders, the first one being the default
 */
export function eventSorts(i18n) {
    return [
        { key: 'date-desc', label: i18n.COM_EVENTGALLERY_BATCHRUN_SORT_DATE_DESC, compare: byDate(true) },
        { key: 'date-asc', label: i18n.COM_EVENTGALLERY_BATCHRUN_SORT_DATE_ASC, compare: byDate(false) },
        { key: 'name-asc', label: i18n.COM_EVENTGALLERY_BATCHRUN_SORT_NAME_ASC, compare: byLabel(true) },
        { key: 'name-desc', label: i18n.COM_EVENTGALLERY_BATCHRUN_SORT_NAME_DESC, compare: byLabel(false) },
    ];
}

/**
 * The filters, built from the events which are actually there.
 *
 * A site with nothing but local events gains nothing from an "S3 Storage" entry
 * which matches nothing, so the storage entries come from the list rather than
 * from the four folder types the component knows. The storage name is the one
 * the events list shows as the source of an event.
 *
 * @param   {Object}  i18n   the translations of the screen
 * @param   {Array}   items  the events the screen loaded
 * @return  {Array}   the filters, "all entries" excluded - the list adds that
 */
export function eventFilters(i18n, items) {
    const filters = [];

    if (items.some((item) => item.isNew)) {
        filters.push({
            key: 'new',
            label: i18n.COM_EVENTGALLERY_BATCHRUN_FILTER_NEW,
            test: (item) => item.isNew,
        });
    }

    const storages = [];
    items.forEach((item) => {
        if (item.storage && !storages.some((one) => one.type === item.foldertype)) {
            storages.push({ type: item.foldertype, label: item.storage });
        }
    });

    // one kind of storage is not a choice
    if (storages.length > 1) {
        storages.forEach((storage) => {
            filters.push({
                key: 'storage-' + storage.type,
                label: storage.label,
                test: (item) => item.foldertype === storage.type,
            });
        });
    }

    return filters;
}
