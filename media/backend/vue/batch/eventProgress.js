import { plural } from '../../js/Sprintf.js';

/**
 * What an event row should say while the images of the run are being processed.
 *
 * The second phase of the two event screens does not work through the events one
 * by one: it flattens the files of the whole selection and cuts that into
 * batches, so one request can hold files of two events. The event row therefore
 * never hears about itself again - which is why it used to keep saying "done"
 * from the moment its scan came back, with its images still ahead of it.
 *
 * Nothing has to be reorganised for that, because the row already owns the file
 * objects and phase two already writes a status into each of them. The row's own
 * state is simply read back off them.
 */

/**
 * @param   {Array|null}  files  the files of one event, as the scan left them
 * @return  {{status: string, handled: number, total: number, progress: number}}
 */
export function eventStatus(files) {
    const list = files || [];
    const total = list.length;

    // the scan found nothing to do for this event, so the run really is over for it
    if (total === 0) {
        return { status: 'done', handled: 0, total: 0, progress: 100 };
    }

    const failed = list.filter((file) => file.status === 'failed').length;
    const handled = list.filter((file) => file.status === 'done').length + failed;

    return {
        status: handled < total ? 'running' : (failed > 0 ? 'failed' : 'done'),
        handled,
        total,
        // a file which failed is a file which was handled: the bar measures how
        // much of the work is behind us, not how much of it worked
        progress: Math.round((handled / total) * 100),
    };
}

/**
 * The line under the name of an event while, and after, its images are processed.
 *
 * @param   {Object}  i18n   the translations of the screen
 * @param   {Object}  state  what eventStatus() returned
 * @return  {string|undefined}
 */
export function progressText(i18n, state) {
    if (state.total === 0) {
        return undefined;
    }

    if (state.status === 'running') {
        return plural(i18n, 'COM_EVENTGALLERY_BATCHRUN_ITEM_PROGRESS', state.total, state.handled, state.total);
    }

    return plural(i18n, 'COM_EVENTGALLERY_BATCHRUN_ITEM_IMAGES', state.total, state.total);
}
