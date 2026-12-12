/**
 * The window the upload list shows of a long queue.
 *
 * A wedding photographer drops 1200 files at once. Rendering 1200 rows and
 * patching a progress wash into one of them a few times per second keeps the
 * page busy for nothing: what the user wants to see is the row at work, the rows
 * which need an answer, what went wrong and a bit of what is still to come and
 * what just finished. Everything else is counted, not drawn, until "Show all"
 * asks for it.
 *
 * A function of its arguments only, so the list and the specs can share it.
 */

// a list this short is drawn whole: the window would hide less than it explains
export const WINDOW_FROM = 61;
export const FIRST_FAILED = 50;
export const FIRST_REJECTED = 50;
export const FIRST_QUEUED = 25;
export const LAST_FINISHED = 25;

// the row at work, and the rows which wait for an answer: a question must never be hidden
const ALWAYS = ['fetching', 'uploading', 'processing', 'checking', 'conflict'];
const ATTENTION = ['failed', 'rejected'];
const FINISHED = ['done', 'cancelled', 'skipped'];

/**
 * @param {Object[]} items the rows of the queue, in the order they were added
 * @param {{expanded?: boolean}} options `expanded` shows every row
 * @return {{rows: Object[], hidden: {finished: number, waiting: number, attention: number}}}
 *         the rows to draw, in add order, and how many of each kind are left out
 */
export function visibleRows(items, { expanded = false } = {}) {
    const list = Array.isArray(items) ? items : [];
    const hidden = { finished: 0, waiting: 0, attention: 0 };

    if (expanded || list.length < WINDOW_FROM) {
        return { rows: list.slice(), hidden };
    }

    // the finished rows are shown from the end: the newest ones are the ones just
    // scrolled past, the first ones were seen long ago
    const finishedTotal = list.filter((item) => FINISHED.includes(item.status)).length;
    const finishedToSkip = Math.max(0, finishedTotal - LAST_FINISHED);

    const seen = { failed: 0, rejected: 0, queued: 0, finished: 0 };

    const rows = list.filter((item) => {
        const status = item.status;

        if (ALWAYS.includes(status)) {
            return true;
        }

        if (ATTENTION.includes(status)) {
            seen[status] += 1;
            if (seen[status] <= (status === 'failed' ? FIRST_FAILED : FIRST_REJECTED)) {
                return true;
            }
            hidden.attention += 1;
            return false;
        }

        if (status === 'queued') {
            seen.queued += 1;
            if (seen.queued <= FIRST_QUEUED) {
                return true;
            }
            hidden.waiting += 1;
            return false;
        }

        if (FINISHED.includes(status)) {
            seen.finished += 1;
            if (seen.finished > finishedToSkip) {
                return true;
            }
            hidden.finished += 1;
            return false;
        }

        // a state this file does not know is safer shown than counted under a
        // heading which does not fit it
        return true;
    });

    return { rows, hidden };
}
