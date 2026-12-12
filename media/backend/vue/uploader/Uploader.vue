<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import DropZone from './components/DropZone.vue';
import GoogleFilePicker from './components/GoogleFilePicker.vue';
import SourceTabs from './components/SourceTabs.vue';
import UploadList from './components/UploadList.vue';
import UploadPanel from './components/UploadPanel.vue';
import { useUploadQueue } from './useUploadQueue';
import { sprintf } from '../../js/Sprintf.js';
import { formatBytes, isUnlimited } from './uploadRules';
import { addedSentence, describer, summarySentence } from './uploadTexts';

/**
 * The upload screen: where the files come from, the queue which sends them and
 * the one place which tells a screen reader what happened.
 *
 * It owns what the components below it must not: the queue, the form token,
 * the source which was picked, the resize setting, the live region, the guard
 * against leaving the page while files wait, and the guard against a file
 * dropped next to the drop zone - a browser opens such a file in the tab, and
 * with it the running upload is gone.
 */
const props = defineProps({
    i18n: { type: Object, required: true },
    // 'administrator' | 'site'
    client: { type: String, default: 'administrator' },
    uploadUrl: { type: String, required: true },
    // the address which says which names the event already has; none, and
    // the queue never asks before it sends - the server's 409 still guards
    existsUrl: { type: String, default: '' },
    csrfToken: { type: String, default: '' },
    // the header the token travels in (data-token-header); none: the body field of an older template
    tokenHeader: { type: String, default: '' },
    // bytes; anything which is not > 0 is no limit
    maxFileSize: { type: Number, default: 0 },
    // lower case, without the dot; empty means no type check on this side
    allowedExtensions: { type: Array, default: () => [] },
    // the `accept` of the file dialog
    accept: { type: String, default: '' },
    maxImageSize: { type: Number, default: 0 },
    initDoResize: { type: Boolean, default: false },
    eventName: { type: String, default: '' },
    // where the summary of a finished run leads; nothing, and there is no link
    doneUrl: { type: String, default: '' },
    // Smart Search, for the warning of an index which could not be updated; nothing, and there is no link
    searchIndexUrl: { type: String, default: '' },
    // the language tag of the page, e.g. 'de-DE'
    locale: { type: String, default: '' },
    // the addresses of the Google picker; null hides the Google tab
    googlePickerUrls: { type: Object, default: null },
});

const PREFIX = 'COM_EVENTGALLERY_EVENT_UPLOAD_';
const STORAGE_KEY = 'eg-fileupload-mode';
const MODES = ['FILE', 'GOOGLE'];

const text = (key, ...values) => sprintf(props.i18n[PREFIX + key], ...values);

// a ref and not the prop: Resume renews the token, and the queue reads the
// fields when a row is sent, not when it was added
const token = ref(props.csrfToken);
const fields = () => (token.value && !props.tokenHeader ? { [token.value]: '1' } : {});
const headers = () => (token.value && props.tokenHeader ? { [props.tokenHeader]: token.value } : {});

/**
 * A fresh form token, read from this very page. A session which expired and
 * was renewed in another tab has a new token, and the one the page was printed
 * with is refused for good - so Resume asks the page again before it sends.
 * The page is fetched rather than an endpoint added: it exists in both clients,
 * and it is the one address which is known to carry the token.
 *
 * @return {Promise<string>} the token, or the kind of pause which stands in
 *     its way: 'network' when the page can not be fetched, 'session' when the
 *     answer is not the upload page - a login form, or the redirect of the site
 *     to its list of events
 */
async function freshToken() {
    let response;

    try {
        response = await fetch(window.location.href, { credentials: 'same-origin' });
    } catch (ignored) {
        return 'network';
    }

    if (!response.ok) {
        return 'network';
    }

    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
    const uploader = page.getElementById('uploader');
    const found = uploader ? uploader.getAttribute('data-csrf-token') : null;

    return found || 'session';
}

/**
 * Asks the server which of the names the event already has, so that the
 * question is asked before 12 MB are sent for a refusal. A throw here is
 * caught by the queue: the rows are queued as if nothing was asked.
 *
 * @param {string[]} names
 * @return {Promise<string[]>}
 */
async function checkExisting(names) {
    const body = new URLSearchParams();

    names.forEach((name) => body.append('names[]', name));
    Object.entries(fields()).forEach(([name, value]) => body.append(name, value));

    const response = await fetch(props.existsUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', ...headers() },
        body,
    });

    if (!response.ok) {
        throw new Error('HTTP ' + response.status);
    }

    const answer = await response.json();

    return Array.isArray(answer.existing) ? answer.existing : [];
}

const describe = describer({ i18n: props.i18n, client: props.client, locale: props.locale });

const queue = useUploadQueue({
    uploadUrl: props.uploadUrl,
    fields,
    headers,
    maxFileSize: props.maxFileSize,
    allowedExtensions: props.allowedExtensions,
    describe,
    checkExisting: props.existsUrl ? checkExisting : undefined,
});

// at the top level, so that the template can read them without `.value`
const { items, counts, progress, busy, paused, lastAdd, result } = queue;

/**
 * The source which was picked last time. Storage can be gone or refuse in a
 * private window; the screen starts with the local files then.
 */
function readMode() {
    try {
        const stored = localStorage.getItem(STORAGE_KEY);

        return MODES.includes(stored) ? stored : 'FILE';
    } catch (ignored) {
        return 'FILE';
    }
}

const mode = ref(readMode());

watch(mode, (value) => {
    try {
        localStorage.setItem(STORAGE_KEY, value);
    } catch (ignored) {
        // a choice which is not remembered is still a choice
    }
});

const tabs = computed(() => [{ id: 'FILE', label: text('SELECT_LOCAL_FILES') }].concat(
    props.googlePickerUrls ? [{ id: 'GOOGLE', label: text('SELECT_GOOGLE_PHOTOS') }] : [],
));

// a remembered Google source on a page without Google addresses shows the
// local files - and stays in storage, because only the tabs write there
const activeMode = computed(() => (tabs.value.some((tab) => tab.id === mode.value) ? mode.value : 'FILE'));

const doResize = ref(props.initDoResize);

const dropZone = ref(null);

/**
 * The one live region of the page. It is emptied first: the same sentence
 * twice in a row - two selections of five files - has to be read twice, and a
 * live region only reacts to a change.
 */
const announcement = ref('');

async function say(sentence) {
    announcement.value = '';
    await nextTick();
    announcement.value = sentence;
}

// what was added, once per selection - and once the server has answered, the
// question, if the event has some of the files. A question which a 409 brings
// later is shown by the row and the panel and not announced again
watch(lastAdd, (add, previous) => {
    if (typeof add.conflicts === 'number' && previous && previous.conflicts === null) {
        if (add.conflicts > 0) {
            say(text('CONFLICTS', add.conflicts));
        }
        return;
    }
    say(addedSentence(props.i18n, add));
});

const pauseSentence = (kind) => text(kind === 'session' ? 'PAUSED_SESSION' : 'PAUSED_NETWORK');

// when the file which trips the pause was the last one, the run ends in the
// same tick: two sentences said in one tick would leave only the last one, so
// the pause goes in front of the summary then, and is said alone otherwise
watch(paused, (kind) => {
    if (kind && result.value === null) {
        say(pauseSentence(kind));
    }
});

// the search index of the run is said with the summary, which is the place the panel shows it
watch(result, (summary) => {
    if (summary) {
        say((paused.value ? pauseSentence(paused.value) + ' ' : '')
            + summarySentence(props.i18n, summary, props.eventName)
            + (summary.indexWarning ? ' ' + summary.indexWarning : ''));
    }
});

/**
 * The browser asks before the page is left while files wait, are on their
 * way, or a question is open - all of which the queue counts as busy.
 */
const guard = (event) => {
    event.preventDefault();
    event.returnValue = '';
};

watch(busy, (on) => {
    window[on ? 'addEventListener' : 'removeEventListener']('beforeunload', guard);
});

/**
 * A file which misses the drop zone would be opened by the browser, in this
 * tab, and take the running upload with it. Only files are taken away from
 * the browser - a dragged link dropped on the page keeps opening.
 */
const swallowFileDrag = (event) => {
    if (event.dataTransfer && Array.from(event.dataTransfer.types).includes('Files')) {
        event.preventDefault();
    }
};

onMounted(() => {
    window.addEventListener('dragover', swallowFileDrag);
    window.addEventListener('drop', swallowFileDrag);
});

onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', guard);
    window.removeEventListener('dragover', swallowFileDrag);
    window.removeEventListener('drop', swallowFileDrag);
    queue.dispose();
});

/** the resize setting of this moment goes with the files, one add() per selection */
function addLocal(descriptors) {
    queue.add(descriptors.map((one) => ({ ...one, doResize: doResize.value })));
}

/**
 * The Google picker hands over a whole selection at once, already described
 * for the queue: each row brings its `prepare()` - the queue fetches the bytes
 * when its turn comes - or the reason it cannot be fetched. The resize
 * checkbox of the local files has no say here: the picker has its own.
 */
function addGoogle(descriptors) {
    queue.add(descriptors);
}

/**
 * The nearest control when the one which had the focus is gone: the select
 * button, or in Google mode - which has no such button - the active tab.
 */
function focusSelect() {
    if (dropZone.value) {
        dropZone.value.focusSelect();
        return;
    }

    const tab = document.getElementById('eg-upload-tab-' + activeMode.value);

    if (tab) {
        tab.focus();
    }
}

/**
 * Resume, with a token which is good: the queue is only pumped once the page
 * handed one over. When it does not, the pause stays - with the reason which
 * is true now, said again, because the person pressed a button and heard
 * nothing otherwise.
 */
async function resume() {
    const answer = await freshToken();

    if (answer === 'network' || answer === 'session') {
        queue.pause(answer);
        say(pauseSentence(answer));
        return;
    }

    token.value = answer;
    queue.resume();
}

/** the button this was pressed on is disabled afterwards, which strands the focus */
async function clear() {
    queue.clearFinished();
    await nextTick();
    focusSelect();
}

const types = computed(() => props.allowedExtensions.map((one) => one.toUpperCase()).join(', '));

const hint = computed(() => (isUnlimited(props.maxFileSize)
    ? text('HINT_TYPES', types.value)
    : text('HINT_TYPES_LIMIT', types.value, formatBytes(props.maxFileSize, props.locale))));

const resizeLabel = computed(() => text('DO_RESIZE_LABEL', props.maxImageSize));

// the frozen summary survives "Remove finished from the list", which can empty
// the list; `result` goes back to null when the next run starts
const showPanel = computed(() => items.value.length > 0 || result.value !== null);
</script>

<template>
  <div class="eg-upload" data-eg-upload>
    <p class="eg-upload__sr-only" role="status" aria-live="polite" data-eg-upload-live>{{ announcement }}</p>

    <div class="card mb-3">
      <div class="card-body">
        <SourceTabs v-if="tabs.length > 1" v-model="mode" :tabs="tabs" :label="text('SOURCE_LABEL')" />

        <div
          id="eg-upload-tabpanel"
          :role="tabs.length > 1 ? 'tabpanel' : null"
          :aria-labelledby="tabs.length > 1 ? 'eg-upload-tab-' + activeMode : null"
          data-eg-upload-tabpanel
        >
          <template v-if="activeMode === 'FILE'">
            <div class="form-check mb-3">
              <input
                id="eg-upload-resize"
                v-model="doResize"
                class="form-check-input"
                type="checkbox"
                aria-describedby="eg-upload-resize-help"
                data-eg-upload-resize
              />
              <label class="form-check-label" for="eg-upload-resize">{{ resizeLabel }}</label>
              <div id="eg-upload-resize-help" class="form-text">{{ text('RESIZE_HELP') }}</div>
            </div>
            <DropZone ref="dropZone" :accept="accept" :hint="hint" :i18n="i18n" @add-files="addLocal" />
          </template>
          <GoogleFilePicker
            v-else
            :max-image-size="maxImageSize"
            :google-picker-urls="googlePickerUrls"
            :csrf-token="token"
            :i18n="i18n"
            @add-files="addGoogle"
          />
        </div>
      </div>
    </div>

    <UploadPanel
      v-if="showPanel"
      :counts="counts"
      :progress="progress"
      :busy="busy"
      :paused="paused"
      :result="result"
      :done-url="doneUrl"
      :search-index-url="searchIndexUrl"
      :event-name="eventName"
      :client="client"
      :locale="locale"
      :i18n="i18n"
      @cancel-all="queue.cancelAll()"
      @retry-open="queue.retryOpen()"
      @clear-finished="clear()"
      @resume="resume()"
      @overwrite-all="queue.overwriteAll()"
      @skip-all="queue.skipAll()"
    >
      <UploadList
        :items="items"
        :idle="!busy"
        :i18n="i18n"
        :locale="locale"
        :client="client"
        @remove="queue.remove"
        @cancel="queue.cancel"
        @retry="queue.retry"
        @overwrite="queue.overwrite"
        @skip="queue.skip"
        @focus-select="focusSelect"
      />
    </UploadPanel>
  </div>
</template>
