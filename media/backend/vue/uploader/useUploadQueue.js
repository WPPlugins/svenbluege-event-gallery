import { computed, markRaw, reactive, ref } from 'vue';
import { checkFile, fileKey } from './uploadRules';

// There is one lane and no setting for more: a tab never has two uploads in flight. Every
// upload updates Joomla's search index, which cannot take two updates of the same event at
// once ("Duplicate entry ... idx_term_language"), and every request can resize, create all
// thumbnails and push to S3 - a shared host which gets four of those at once answers the
// fifth with a 503. See pump().

// lost connections in a row before the queue pauses
export const BREAKER_AFTER = 3;
// resume() re-sends a row which tripped the pause only while attempts < 2
export const REQUEUE_ATTEMPTS = 2;
// ms between two progress patches of a row
export const PROGRESS_INTERVAL = 100;
export const ACTIVE = ['fetching', 'uploading', 'processing'];

// a row in one of these is still to come, so the same file is not taken twice
const WAITING = ['checking', 'conflict', 'queued'];
// what "clear finished" takes away; a failed row and a question stay until somebody answered them
const CLEARABLE = ['done', 'cancelled', 'rejected', 'skipped'];
// what the progress bar is about
const COUNTED = ['queued', 'done', 'failed'].concat(ACTIVE);

// the base of a tally which adds nothing to the rows it is given
const NOTHING_CLEARED = Object.freeze({ done: 0, cancelled: 0, rejected: 0, skipped: 0 });

const HTML_DOCUMENT = /^\s*<(!doctype|html)/i;

/**
 * @param {string} text
 * @return {Object|null} the body when it is a JSON object, else null
 */
function parseBody(text) {
    try {
        const parsed = JSON.parse(text);
        return parsed !== null && typeof parsed === 'object' ? parsed : null;
    } catch (ignored) {
        // an error page, a notice in front of the JSON, nothing at all
        return null;
    }
}

const isText = (value) => typeof value === 'string' && value !== '';

/**
 * The sentence of the server. The upload task answers `{error: "..."}`, Joomla
 * itself - a refused session never reaches the task - `{error: true, code, message}`.
 * Raw text or HTML is never the message: an error page in a table row helps nobody.
 *
 * @param {Object|null} body
 * @return {string}
 */
function messageOf(body) {
    if (body && isText(body.error)) {
        return body.error;
    }
    if (body && isText(body.message)) {
        return body.message;
    }
    return '';
}

/**
 * @param {number} status
 * @param {string} text
 * @param {Object|null} body
 * @return {string|null} the kind of failure, null for a stored file
 */
function kindOf(status, text, body) {
    if (status === 0) {
        return 'network';
    }
    if (status >= 200 && status < 300) {
        if (body && isText(body.filename)) {
            return null;
        }
        // the login page of the site or of a proxy, answered with a 200
        return HTML_DOCUMENT.test(text) ? 'session' : 'unexpected';
    }
    if (status === 409) {
        // the upload task says `exists: true` with its 409. A 409 of a proxy or of a
        // security plugin does not, and asking "overwrite?" for that one would ask
        // again after every answer
        return body && body.exists === true ? 'conflict' : 'refused';
    }
    if (status === 401 || status === 403) {
        return 'session';
    }
    if (status === 413) {
        return 'size';
    }
    if (status >= 400 && status < 500) {
        return 'refused';
    }
    if (status >= 500) {
        return 'server';
    }
    // a 1xx or 3xx a page never gets to see; whatever it is, it is no stored file
    return 'unexpected';
}

/**
 * Sends one file and says what became of it.
 *
 * It settles in `onreadystatechange` and not in onload/onerror: the shared mock of
 * the specs calls `onerror` for an answer which is not a 2xx, a real XMLHttpRequest
 * does not - readystatechange behaves the same in both.
 *
 * There is no `xhr.timeout` on purpose: an upload into an S3 folder creates every
 * thumbnail inside the request, and nobody knows how long that may take.
 *
 * @param {string} url
 * @param {FormData} formData sent as it is
 * @param {{onProgress: Function, onSent: Function, headers: Object}} hooks
 *        onProgress(loaded, total) while bytes leave, onSent() once the last one left;
 *        headers: more headers of the request - the token, when the page names its header
 * @return {{promise: Promise<Object>, abort: Function}} the promise resolves with the
 *         answer of the server and rejects with `{kind, status, message, exists?, filename?}`
 */
export function postFile(url, formData, { onProgress, onSent, headers } = {}) {
    const xhr = new XMLHttpRequest();

    let aborted = false;
    let settled = false;
    let resolve;
    let reject;

    const promise = new Promise((resolver, rejecter) => {
        resolve = resolver;
        reject = rejecter;
    });

    const settle = () => {
        if (settled) {
            return;
        }
        settled = true;

        if (aborted) {
            reject({ kind: 'aborted', status: 0, message: '' });
            return;
        }

        const text = typeof xhr.responseText === 'string' ? xhr.responseText : '';
        const body = parseBody(text);
        const kind = kindOf(xhr.status, text, body);

        if (kind === null) {
            resolve(body);
            return;
        }

        const failure = { kind, status: xhr.status, message: messageOf(body) };

        if (kind === 'conflict') {
            // only an answer which says so is a conflict, see kindOf()
            failure.exists = true;
            failure.filename = isText(body.filename) ? body.filename : '';
        }

        reject(failure);
    };

    if (xhr.upload) {
        xhr.upload.addEventListener('progress', (event) => {
            if (event && event.lengthComputable && typeof onProgress === 'function') {
                onProgress(event.loaded, event.total);
            }
        });
        xhr.upload.addEventListener('load', () => {
            if (typeof onSent === 'function') {
                onSent();
            }
        });
    }

    xhr.onreadystatechange = () => {
        if (xhr.readyState === 4) {
            settle();
        }
    };

    xhr.open('POST', url, true);
    Object.keys(headers || {}).forEach((name) => xhr.setRequestHeader(name, headers[name]));
    xhr.send(formData);

    return {
        promise,
        abort() {
            if (settled) {
                return;
            }
            // the flag comes first: a real abort fires readystatechange with status 0
            // before anything else, and that must not be read as a lost connection
            aborted = true;
            xhr.abort();
            // a request which never left fires nothing at all
            settle();
        },
    };
}

/**
 * The files of the upload screen: a list which can grow while it runs.
 *
 * It is not a component for the reason useBatchQueue() is none: without a mount the
 * order, the counting, the pause and the questions can be tested directly. It is
 * not useBatchQueue() either - that one runs a fixed list of tasks to its end,
 * while this one takes files at any time, knows every file as a row with a state
 * of its own and can be asked to send a single row again.
 *
 * The queue makes no text. Whatever a row has to say comes from `describe(code,
 * params)` of the caller, or from the server.
 *
 * @param {Object}   options
 * @param {string}   options.uploadUrl
 * @param {Function} options.fields            (item) => Object, extra POST fields; read when the
 *                                             row is SENT, because the token can change on resume
 * @param {Function} options.headers           optional, (item) => Object, extra headers of the
 *                                             request - the token, when the page names its header;
 *                                             read when the row is sent, as the fields
 * @param {number}   options.maxFileSize       bytes; see isUnlimited()
 * @param {string[]} options.allowedExtensions lower case, without dot; empty = no type check here
 * @param {Function} options.describe          (code, params) => string
 * @param {Function} options.checkExisting     optional, (names) => Promise<string[]>: which of the
 *                                             names the event already has
 * @param {Function} options.send              postFile(), or a stand-in of a spec
 * @param {Function} options.now               Date.now, or a stand-in of a spec
 */
export function useUploadQueue({
    uploadUrl,
    fields,
    headers,
    maxFileSize,
    allowedExtensions,
    describe = (code) => code,
    checkExisting,
    send = postFile,
    now = Date.now,
} = {}) {
    const items = ref([]);
    const paused = ref(false);
    const lastAdd = ref(null);
    const result = ref(null);

    // the number of the current run. The progress reads it, so it is a ref - but it
    // never leaves this function
    const run = ref(0);
    // what clearFinished() and remove() took out of the current run, with the bytes
    // the progress bar would miss: the result and the progress still count a
    // cleared row, the list (`counts`) does not
    const clearedOfRun = reactive({ done: 0, cancelled: 0, rejected: 0, skipped: 0, bytes: 0, unknown: 0 });
    // what the server said about its search index during the current run: it is said once in
    // the summary and not once per file, and a cleared row must not take it away
    let indexWarningOfRun = '';

    // XHR handles and AbortControllers are nothing a template has to react to
    const handles = new Map();

    let nextId = 1;
    let running = false;
    let disposed = false;
    // the ids of the rows which lost their connection, one after the other
    let streak = [];
    // the id of the row whose session was refused
    let refused = [];

    const tally = (rows, base) => {
        const numbers = {
            queued: 0, checking: 0, conflict: 0, active: 0,
            done: base.done, failed: 0, cancelled: base.cancelled, rejected: base.rejected, skipped: base.skipped,
        };
        rows.forEach((item) => {
            numbers[ACTIVE.includes(item.status) ? 'active' : item.status] += 1;
        });
        return numbers;
    };

    // the rows which are in the list and nothing else: a cleared row is gone, and
    // the buttons of the panel which read these numbers follow the list
    const counts = computed(() => tally(items.value, NOTHING_CLEARED));

    // undecided files are work which is not done: the leave guard stays on, and so
    // it does while the queue is paused with files waiting
    const busy = computed(() => items.value.some((item) => WAITING.includes(item.status) || ACTIVE.includes(item.status)));

    const progress = computed(() => {
        const rows = items.value.filter((item) => item.run === run.value && COUNTED.includes(item.status));
        const files = rows.length + clearedOfRun.done;

        if (files === 0) {
            return { files: 0, handled: 0, percent: 0, loaded: 0, total: 0, known: true };
        }

        const sized = rows.filter((item) => item.size > 0);
        const unknown = rows.length - sized.length + clearedOfRun.unknown;
        const total = sized.reduce((sum, item) => sum + item.size, 0) + clearedOfRun.bytes;
        // a file whose size nobody knows yet weighs what the others weigh on average
        const mean = files > unknown ? total / (files - unknown) : 1;

        const fraction = (item) => {
            if (item.status === 'done' || item.status === 'failed' || item.status === 'processing') {
                return 1;
            }
            if (item.status === 'uploading' && item.size > 0) {
                return Math.min(1, item.loaded / item.size);
            }
            return 0;
        };

        let loaded = clearedOfRun.bytes;
        let weighed = clearedOfRun.bytes + clearedOfRun.unknown * mean;

        rows.forEach((item) => {
            if (item.size > 0) {
                loaded += fraction(item) * item.size;
            }
            weighed += fraction(item) * (item.size > 0 ? item.size : mean);
        });

        return {
            files,
            handled: rows.filter((item) => item.status === 'done' || item.status === 'failed').length + clearedOfRun.done,
            percent: Math.round((weighed / (total + unknown * mean)) * 100),
            loaded: Math.round(loaded),
            total,
            known: unknown === 0,
        };
    });

    function find(id) {
        return items.value.find((item) => item.id === id);
    }

    /**
     * A row gets in line. When nothing was going on, this is where a run starts:
     * the bar begins at 0 again and the summary of the last run goes away.
     */
    function toWaiting(item, status) {
        if (!running) {
            running = true;
            run.value += 1;
            Object.keys(clearedOfRun).forEach((name) => { clearedOfRun[name] = 0; });
            indexWarningOfRun = '';
            result.value = null;
        }
        item.status = status;
        item.run = run.value;
    }

    /**
     * Called at the end of everything which changes a row - there is no watcher, so
     * `result` is there in the same tick in which the last row ended.
     */
    function sync() {
        if (!running || busy.value) {
            return;
        }
        running = false;

        const numbers = tally(items.value.filter((item) => item.run === run.value), clearedOfRun);

        result.value = {
            uploaded: numbers.done,
            failed: numbers.failed,
            cancelled: numbers.cancelled,
            rejected: numbers.rejected,
            skipped: numbers.skipped,
            kind: numbers.failed > 0 ? 'warning' : (numbers.cancelled > 0 ? 'info' : 'success'),
            // the files are stored all the same, so it does not change the kind
            indexWarning: indexWarningOfRun,
        };
    }

    function reset(item) {
        item.loaded = 0;
        item.progress = 0;
        item.message = '';
        item.errorKind = null;
    }

    function fail(item, kind, status, message) {
        item.status = 'failed';
        // the wash of a failed row is full: it is dealt with, only not well
        item.progress = 100;
        item.errorKind = kind;
        item.message = message || describe('error-' + kind, { name: item.name, status });
    }

    function pause(kind) {
        if (kind === 'session' || kind === 'network') {
            paused.value = kind;
        }
    }

    /**
     * What a request which did not store the file means for the row and for the queue.
     */
    function settleFailure(item, failure) {
        const kind = failure && isText(failure.kind) ? failure.kind : 'unexpected';
        const status = failure && typeof failure.status === 'number' ? failure.status : 0;
        const message = failure && isText(failure.message) ? failure.message : '';

        if (kind === 'aborted') {
            // somebody ended the request: no failure, and no sign of a bad connection
            item.status = 'cancelled';
            return;
        }

        if (kind === 'conflict') {
            // a question and not a failure: the file is kept, nothing pauses
            item.status = 'conflict';
            item.loaded = 0;
            item.progress = 0;
            item.message = message || describe('conflict', { name: item.name });
            streak = [];
            return;
        }

        fail(item, kind, status, message);

        if (kind === 'session') {
            // every further file would be refused the same way
            streak = [];
            refused = [item.id];
            pause('session');
        } else if (kind === 'network') {
            // one file the web server kills looks like this as well, and it would do
            // so on every retry - so a row counts once, however often it is sent
            if (!streak.includes(item.id)) {
                streak.push(item.id);
            }
            if (streak.length >= BREAKER_AFTER) {
                pause('network');
            }
        } else {
            streak = [];
        }
    }

    /**
     * What is sent for a row. The fields are read now and not when the row was added:
     * the token can be another one after a resume.
     */
    function formOf(item) {
        const form = new FormData();
        form.append('file', item.file, item.name);
        form.append('doresize', item.doResize ? 'true' : 'false');
        if (item.overwrite) {
            form.append('overwrite', 'true');
        }
        const extra = (typeof fields === 'function' ? fields(item) : null) || {};
        Object.keys(extra).forEach((name) => form.append(name, extra[name]));
        return form;
    }

    /**
     * One row from "the lane took it" to its end. Everything up to the first await
     * runs synchronously, so the pump sees the row as active at once.
     */
    async function lane(item) {
        item.attempts += 1;

        // cancel() and dispose() take the handle away; a lane which does not find
        // its own handle any more has nothing to say about the row
        let handle;
        const stale = () => handles.get(item.id) !== handle;
        // true once this lane has waited: the pump which started it is gone then
        let fetched = false;

        if (item.prepare && !item.file) {
            item.status = 'fetching';

            const controller = new AbortController();
            handle = { abort: () => controller.abort() };
            handles.set(item.id, handle);

            let file = null;
            try {
                file = await item.prepare(controller.signal);
            } catch (ignored) {
                // told below: whatever went wrong, there is no file
            }
            fetched = true;

            if (stale()) {
                return;
            }
            handles.delete(item.id);

            if (!(file instanceof Blob)) {
                fail(item, 'fetch', undefined, '');
                streak = [];
                finish();
                return;
            }

            item.size = file.size;

            // only now the size is known; the name was checked when the row was added
            const verdict = checkFile({ name: item.name, size: item.size }, { maxFileSize });
            if (verdict) {
                // the row never gets the blob: it is over the limit by definition, and
                // nothing can send a rejected row again
                item.status = 'rejected';
                item.progress = 100;
                item.message = describe(verdict.code, verdict.params);
                streak = [];
                finish();
                return;
            }

            item.file = markRaw(file);
        }

        item.status = 'uploading';

        let patched = null;
        let request;

        const hooks = {
            onProgress(loaded, total) {
                if (stale() || item.status !== 'uploading' || !(total > 0)) {
                    return;
                }
                // a thousand rows and a progress event every few milliseconds
                const time = now();
                if (patched !== null && time - patched < PROGRESS_INTERVAL) {
                    return;
                }
                patched = time;

                // the request is larger than the file (the other fields, the
                // boundaries), so the share is what counts and not the number
                const share = Math.min(1, loaded / total);
                item.loaded = Math.round(share * item.size);
                item.progress = Math.round(share * 100);
            },
            onSent() {
                if (stale() || item.status !== 'uploading') {
                    return;
                }
                // never throttled: from here on the server works, and Cancel is over
                item.status = 'processing';
                item.loaded = item.size;
                item.progress = 100;
            },
        };

        try {
            const extra = (typeof headers === 'function' ? headers(item) : null) || {};
            request = send(uploadUrl, formOf(item), Object.keys(extra).length > 0 ? { ...hooks, headers: extra } : hooks);
        } catch (ignored) {
            // a row without a file, fields() which throws: a mistake of the caller, but
            // the lane is the only one there is - it ends this row and takes the next
            fail(item, 'unexpected', undefined, '');
            streak = [];
            if (fetched) {
                finish();
            } else {
                // the pump which started this lane is still in its loop and takes the
                // next row itself; a thousand such rows must not become a thousand
                // calls inside each other
                sync();
            }
            return;
        }

        handle = { abort: request.abort };
        handles.set(item.id, handle);

        let body = null;
        let failure = null;
        try {
            body = await request.promise;
        } catch (error) {
            failure = error || {};
        }

        if (stale()) {
            return;
        }
        handles.delete(item.id);

        if (failure) {
            settleFailure(item, failure);
        } else {
            item.status = 'done';
            item.loaded = item.size;
            item.progress = 100;
            item.filename = body.filename;
            item.thumbUrl = isText(body.thumbUrl) ? body.thumbUrl : '';
            item.warning = isText(body.warning) ? body.warning : '';
            item.replaced = body.replaced === true;
            if (isText(body.indexWarning)) {
                indexWarningOfRun = body.indexWarning;
            }
            if (item.prepare) {
                // a fetched file is a blob in memory, a selected one only a reference
                item.file = null;
            }
            streak = [];
        }

        finish();
    }

    /**
     * Takes the next row while no row is at work: one request at a time, and the next one only
     * once the last one has answered (or was cancelled while its bytes were still leaving). A
     * Google item is fetched in the same lane, so its fetch waits as well.
     */
    function pump() {
        while (!disposed && !paused.value && !items.value.some((item) => ACTIVE.includes(item.status))) {
            // the first in the order of the list: FIFO, and a row which was put back
            // in its place is next
            const next = items.value.find((item) => item.status === 'queued');
            if (!next) {
                return;
            }
            lane(next);
        }
    }

    function finish() {
        sync();
        pump();
    }

    function preflight(rows, summary) {
        const names = rows.map((item) => item.name).filter((name, index, all) => all.indexOf(name) === index);

        // asked at once, and a function which throws is a question which failed
        new Promise((resolve) => { resolve(checkExisting(names)); })
            // the question is a courtesy which saves sending 12 MB for a refusal;
            // when it fails the server's 409 still guards every file
            .catch(() => [])
            .then((answer) => {
                const existing = Array.isArray(answer) ? answer : [];
                let conflicts = 0;

                rows.forEach((item) => {
                    // cancelled or removed while the answer was on its way
                    if (item.status !== 'checking' || !items.value.includes(item)) {
                        return;
                    }
                    if (existing.includes(item.name)) {
                        item.status = 'conflict';
                        item.message = describe('conflict', { name: item.name });
                        conflicts += 1;
                    } else {
                        toWaiting(item, 'queued');
                    }
                });

                // a new object, so that a watcher fires - unless a newer selection
                // has taken the place meanwhile
                if (lastAdd.value === summary) {
                    lastAdd.value = { ...summary, conflicts };
                }

                finish();
            });
    }

    /**
     * @param {Object[]} descriptors { name, file?, prepare?, type?, doResize, source, key?, reject? }
     */
    function add(descriptors) {
        const summary = { added: 0, rejected: 0, duplicates: 0, conflicts: 0 };
        const rejectedRows = [];
        const checking = [];

        (Array.isArray(descriptors) ? descriptors : []).forEach((descriptor) => {
            const file = descriptor.file || null;
            const name = isText(descriptor.name) ? descriptor.name : (file && file.name) || '';
            const size = file && typeof file.size === 'number' ? file.size : 0;
            const key = descriptor.key || (file ? fileKey(file) : '');

            const verdict = descriptor.reject
                ? { code: descriptor.reject, params: { name } }
                : checkFile({ name, size }, { allowedExtensions, maxFileSize });

            if (!verdict && key !== ''
                && items.value.some((item) => item.key === key && (WAITING.includes(item.status) || ACTIVE.includes(item.status)))) {
                summary.duplicates += 1;
                return;
            }

            const item = reactive({
                id: nextId,
                name,
                size,
                type: descriptor.type || (file && file.type) || '',
                source: descriptor.source || 'local',
                doResize: descriptor.doResize === true,
                key,
                file: file ? markRaw(file) : null,
                prepare: typeof descriptor.prepare === 'function' ? markRaw(descriptor.prepare) : null,
                status: 'rejected',
                loaded: 0,
                progress: 0,
                message: '',
                warning: '',
                filename: '',
                replaced: false,
                thumbUrl: '',
                errorKind: null,
                overwrite: false,
                attempts: 0,
                run: 0,
            });
            nextId += 1;
            items.value.push(item);

            if (verdict) {
                item.progress = 100;
                item.message = describe(verdict.code, verdict.params);
                summary.rejected += 1;
                rejectedRows.push(item);
            } else if (typeof checkExisting === 'function') {
                toWaiting(item, 'checking');
                summary.added += 1;
                checking.push(item);
            } else {
                toWaiting(item, 'queued');
                summary.added += 1;
            }
        });

        // a file which was turned away while a run is on belongs into its summary
        if (running) {
            rejectedRows.forEach((item) => { item.run = run.value; });
        }

        if (checking.length > 0) {
            // not known yet, which is something else than none
            summary.conflicts = null;
        }

        lastAdd.value = summary;

        if (checking.length > 0) {
            // what the ref hands out is what the later comparison has to use
            preflight(checking, lastAdd.value);
        }

        finish();
    }

    function cancelRow(item) {
        const handle = handles.get(item.id);

        // the state first: the abort comes back as a settled request at once
        item.status = 'cancelled';
        handles.delete(item.id);

        if (handle) {
            handle.abort();
        }
    }

    function cancel(id) {
        const item = find(id);

        // every byte is with the server: it will store the file whatever the page does
        if (!item || (item.status !== 'fetching' && item.status !== 'uploading')) {
            return;
        }

        cancelRow(item);
        finish();
    }

    function forget(item) {
        items.value.splice(items.value.indexOf(item), 1);

        if (!CLEARABLE.includes(item.status)) {
            return;
        }

        if (item.run === run.value) {
            clearedOfRun[item.status] += 1;
            if (item.status === 'done') {
                clearedOfRun.bytes += item.size;
                clearedOfRun.unknown += item.size > 0 ? 0 : 1;
            }
        }
    }

    function remove(id) {
        const item = find(id);

        if (!item || ACTIVE.includes(item.status)) {
            return;
        }

        forget(item);
        finish();
    }

    function clearFinished() {
        items.value.filter((item) => CLEARABLE.includes(item.status)).forEach(forget);
        finish();
    }

    function requeue(item) {
        reset(item);
        toWaiting(item, 'queued');
    }

    function retry(id) {
        const item = find(id);

        if (!item || (item.status !== 'failed' && item.status !== 'cancelled')) {
            return;
        }

        requeue(item);
        finish();
    }

    function retryOpen() {
        items.value
            .filter((item) => item.status === 'failed' || item.status === 'cancelled')
            .forEach(requeue);
        finish();
    }

    function answer(item, overwriteIt) {
        if (overwriteIt) {
            item.overwrite = true;
            item.message = '';
            // in place: the row was next once, so it is next again
            toWaiting(item, 'queued');
        } else {
            item.status = 'skipped';
        }
    }

    function decide(id, overwriteIt) {
        const item = find(id);

        if (!item || item.status !== 'conflict') {
            return;
        }

        answer(item, overwriteIt);
        finish();
    }

    function decideAll(overwriteIt) {
        items.value.filter((item) => item.status === 'conflict').forEach((item) => answer(item, overwriteIt));
        finish();
    }

    function cancelAll() {
        items.value.forEach((item) => {
            if (item.status === 'fetching' || item.status === 'uploading') {
                cancelRow(item);
            } else if (item.status === 'queued' || item.status === 'checking') {
                // the rows stay: a selection of 900 files is not lost, Retry brings it back
                item.status = 'cancelled';
            }
        });

        paused.value = false;
        streak = [];
        refused = [];

        finish();
    }

    function resume() {
        if (!paused.value) {
            return;
        }

        // the rows which tripped the pause never had a fair chance - but a file the
        // web server kills would trip it again and again, so only once
        // Both lists, whatever the pause is called by now: pause() from outside - a
        // token which could not be fetched - renames it and must not lose the rows
        refused.concat(streak).forEach((id) => {
            const item = find(id);
            if (item && item.status === 'failed' && item.attempts < REQUEUE_ATTEMPTS) {
                requeue(item);
            }
        });

        paused.value = false;
        streak = [];
        refused = [];

        finish();
    }

    function dispose() {
        const open = Array.from(handles.values());

        // emptied first, so that no lane writes into a row of a page which is going away
        handles.clear();
        disposed = true;

        open.forEach((handle) => handle.abort());
    }

    return {
        items,
        counts,
        progress,
        busy,
        paused,
        lastAdd,
        result,
        add,
        cancel,
        remove,
        retry,
        overwrite: (id) => decide(id, true),
        skip: (id) => decide(id, false),
        overwriteAll: () => decideAll(true),
        skipAll: () => decideAll(false),
        cancelAll,
        retryOpen,
        clearFinished,
        pause,
        resume,
        dispose,
    };
}
