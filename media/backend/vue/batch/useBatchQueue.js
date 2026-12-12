import { computed, ref } from 'vue';

/**
 * Sends a form encoded POST and gives back what the server answered.
 *
 * Every backend task of the maintenance screens answers JSON and expects the form
 * token, in the header the page names or in the body (tokenOf()). Two things this
 * does which the hand written XMLHttpRequest calls of those screens did not:
 *
 * - an answer which is not a 2xx is an error. The screens used to run
 *   `if (xhr.status === 200)` with no else, so a refused token, a PHP fatal or a
 *   timeout advanced their progress as if the item had been processed.
 * - every value is encoded. `Cacheclear.vue` pasted the folder name into the body
 *   unencoded, so a folder with a `&`, a `+` or a space addressed something else
 *   while the screen reported success.
 *
 * @param {string} url
 * @param {Object} fields    name/value pairs for the body; a value may be an array
 * @param {AbortSignal} signal
 * @param {Object} headers   more headers of the request: the token, when the page names its header
 * @return {Promise<*>}      the parsed answer
 */
export async function postForm(url, fields, signal, headers = {}) {
    const body = [];

    Object.keys(fields).forEach((name) => {
        const value = fields[name];
        const values = Array.isArray(value) ? value : [value];
        values.forEach((one) => {
            body.push(encodeURIComponent(name) + '=' + encodeURIComponent(one));
        });
    });

    const response = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', ...headers },
        body: body.join('&'),
        signal,
    });

    const text = await response.text();

    if (!response.ok) {
        // the tasks answer {"error": "..."} on a refusal
        let message = text;
        try {
            const parsed = JSON.parse(text);
            if (parsed && parsed.error) {
                message = parsed.error;
            }
        } catch (ignored) {
            // not JSON: the text itself is the best message there is
        }
        throw new Error(message || ('HTTP ' + response.status));
    }

    try {
        return JSON.parse(text);
    } catch (ignored) {
        // a notice or a warning in front of the JSON ends up here - and an empty
        // body would otherwise produce an error with no message at all, which the
        // screen cannot show
        throw new Error(text || ('HTTP ' + response.status + ': empty answer'));
    }
}

/**
 * Where a tool sends its token: in the header the page names (`data-token-header`,
 * `X-CSRF-Token` on Joomla, `X-WP-Nonce` on WordPress) with the token as its value,
 * as the scripts of the cart do. A page without the attribute - an override of a
 * template from before - gets the body field of Joomla, the token as the name of a
 * field with the value 1.
 *
 * @param {string} token  the form token of the page; '' for none
 * @param {string} header the name of the header; '' for the body field
 * @return {{fields: Object, headers: Object}} what postForm() adds to a request
 */
export function tokenOf(token, header) {
    if (!token) {
        return { fields: {}, headers: {} };
    }

    return header
        ? { fields: {}, headers: { [header]: token } }
        : { fields: { [token]: '1' }, headers: {} };
}

/**
 * Runs tasks with a limited number of requests in flight and counts what happened.
 *
 * This is the part the Sync Database, Thumbnail Generator and Clear Cache screens
 * had three copies of. It is deliberately not a component: without a mount, its
 * behaviour - the lanes, the counting, stopping - can be tested directly.
 *
 * A task is an async function. It may throw; the queue counts that as a failed
 * item and carries on with the rest, because one unreadable file must not end a
 * run over a thousand of them.
 *
 * @param {number|string} parallelRequests how many requests may be in flight
 */
export function useBatchQueue(parallelRequests) {
    // the option is cast with (int) in PHP, so a saved 0 or an empty field
    // arrives here as 0, which would mean a queue that never runs anything
    const lanes = Math.max(1, parseInt(parallelRequests, 10) || 1);

    const total = ref(0);
    const done = ref(0);
    const failed = ref(0);
    const running = ref(false);
    const stopped = ref(false);

    const finished = computed(() => done.value + failed.value);
    const progress = computed(() => (total.value === 0 ? 0 : (finished.value / total.value) * 100));

    let controller = null;

    /**
     * The signal of the current run. A task passes it to postForm() so that
     * stop() really ends the requests which are already on their way instead of
     * only dropping the ones still waiting.
     */
    function signal() {
        return controller ? controller.signal : undefined;
    }

    function reset() {
        total.value = 0;
        done.value = 0;
        failed.value = 0;
        stopped.value = false;
    }

    /**
     * @param {Function[]} tasks
     * @param {number} [inOrder] so many tasks from the start run one after the
     *     other, each answered before the next is sent; the lanes open for the
     *     rest. For tasks whose effect depends on the order they arrive in: Sync
     *     Database adds new folders as events, and each takes the last position.
     * @return {Promise<void>} resolves when every task has been run or dropped
     */
    async function run(tasks, inOrder = 0) {
        reset();

        total.value = tasks.length;

        if (tasks.length === 0) {
            return;
        }

        controller = new AbortController();
        running.value = true;

        let next = 0;

        const lane = async (end) => {
            while (next < end && !stopped.value) {
                const task = tasks[next];
                next += 1;

                try {
                    await task();
                    done.value += 1;
                } catch (error) {
                    // an aborted request is the user pressing stop, not a failure
                    if (!stopped.value) {
                        failed.value += 1;
                    }
                }
            }
        };

        try {
            // one lane first, for the tasks which have to arrive in their order
            await lane(Math.min(Math.max(0, inOrder), tasks.length));
            await Promise.all(Array.from({ length: Math.min(lanes, tasks.length - next) }, () => lane(tasks.length)));
        } finally {
            running.value = false;
            controller = null;
        }
    }

    function stop() {
        if (!running.value) {
            return;
        }
        stopped.value = true;
        if (controller) {
            controller.abort();
        }
    }

    return { total, done, failed, finished, progress, running, stopped, run, stop, reset, signal };
}
