<script setup>
import { computed, onMounted, ref } from 'vue';
import BatchRun from '../batch/BatchRun.vue';
import BatchItemList from '../batch/BatchItemList.vue';
import { useBatchQueue, postForm, tokenOf } from '../batch/useBatchQueue';
import { createBatches } from '../../../common/js/BatchCreator';
import { eventSorts, eventFilters } from '../batch/eventOrder';
import { eventStatus, progressText } from '../batch/eventProgress';
import { plural, sprintf } from '../../js/Sprintf.js';

/**
 * Thumbnail Generator.
 *
 * The same two phases as the sync screen: find out which files have no thumbnail
 * yet, then create them. The second phase is far more expensive here - one S3
 * image can take half a minute - which is why the batches are smaller by default
 * and why scanning alone is worth its own button.
 *
 * A search alone ends in a finding, not in work done: an event whose thumbnails
 * are missing is marked as such - yellow, with the words on its badge - instead
 * of turning green like an event whose thumbnails are all there, the summary is
 * yellow and counts what is missing, and a filter narrows the list to those
 * events (#2143).
 */
const props = defineProps({
    i18n: { type: Object, required: true },
    loadFoldersUrl: { type: String, required: true },
    fileSyncUrl: { type: String, required: true },
    folderSyncUrl: { type: String, required: true },
    csrfToken: { type: String, required: true },
    // the header the token travels in (data-token-header); none: the body field
    tokenHeader: { type: String, default: '' },
    fileBatchSize: { type: [Number, String], default: 5 },
    maxParallelRequests: { type: [Number, String], default: 4 },
});

const queue = useBatchQueue(props.maxParallelRequests);

const items = ref([]);
const activePhase = ref(-1);
const loading = ref(true);
const loadError = ref('');
const refreshEtags = ref(true);

/** whether the thumbnail phase belongs to the run which is going on */
const runsFilePhase = ref(false);

/** frozen result of the last run, so the selection cannot rewrite it afterwards */
const result = ref(null);

const selected = computed(() => items.value.filter((item) => item.checked));

const scannedFiles = computed(() => selected.value.flatMap((item) => item.files || []));

const liveFailures = computed(() => {
    const list = [];

    selected.value.forEach((item) => {
        // the event itself, not its images: a row whose badge turned red because
        // one of its 340 images failed is named by that image below, not twice
        if (item.scan === 'failed') {
            list.push({ label: item.label, message: item.message || '' });
        }
        (item.files || []).forEach((file) => {
            if (file.status === 'failed') {
                list.push({ label: item.label + ' / ' + file.filename, message: file.error || '' });
            }
        });
    });

    return list;
});

const liveCounts = computed(() => {
    const events = selected.value;
    const files = runsFilePhase.value ? scannedFiles.value : [];

    return {
        total: events.length + files.length,
        done: events.filter((item) => item.scan === 'done').length
            + files.filter((file) => file.status === 'done').length,
        failed: liveFailures.value.length,
    };
});

const counts = computed(() => result.value || liveCounts.value);
const failures = computed(() => (result.value ? result.value.failures : liveFailures.value));

/** the events whose search found thumbnails missing, and how many images that is */
const missing = computed(() => {
    const events = items.value.filter((item) => item.status === 'warning');
    return { events: events.length, images: events.reduce((sum, item) => sum + (item.files || []).length, 0) };
});

/**
 * The summary of a search which found something: how many images in how many
 * events, and what to do about it. Both counts are whole texts with their own
 * singular, never a number glued to a word.
 */
const liveMissingNote = computed(() => (missing.value.events > 0
    ? sprintf(
        props.i18n.COM_EVENTGALLERY_THUMBNAILGENERATOR_MISSING_SUMMARY,
        plural(props.i18n, 'COM_EVENTGALLERY_BATCHRUN_N_IMAGES', missing.value.images, missing.value.images),
        plural(props.i18n, 'COM_EVENTGALLERY_BATCHRUN_N_EVENTS', missing.value.events, missing.value.events),
    )
    : ''));
const note = computed(() => (result.value ? result.value.note : liveMissingNote.value));
const attention = computed(() => (result.value ? result.value.attention : missing.value.events > 0));

const phases = computed(() => [
    {
        label: props.i18n.COM_EVENTGALLERY_THUMBNAILGENERATOR_GETMISSINGTHUMBNAILS,
        count: selected.value.length,
        countKey: 'COM_EVENTGALLERY_BATCHRUN_N_EVENTS',
    },
    {
        label: props.i18n.COM_EVENTGALLERY_THUMBNAILGENERATOR_START_THUMBNAILCREATION,
        count: scannedFiles.value.length,
        countKey: 'COM_EVENTGALLERY_BATCHRUN_N_IMAGES',
    },
]);

const sorts = computed(() => eventSorts(props.i18n));

/**
 * The filters of the sync screen, plus one which is there only once a search has
 * found thumbnails missing: it narrows the list to those events, so that the
 * owner can see where the work is and start the next run on them alone.
 */
const filters = computed(() => {
    const list = eventFilters(props.i18n, items.value);

    if (missing.value.events > 0) {
        list.unshift({
            key: 'missing',
            label: props.i18n.COM_EVENTGALLERY_THUMBNAILGENERATOR_FILTER_MISSING,
            test: (item) => item.status === 'warning',
        });
    }

    return list;
});

/** the token of every request: in the header the page names, else in the body */
const sentToken = tokenOf(props.csrfToken, props.tokenHeader);

function token() {
    return sentToken.fields;
}

function setItem(updated) {
    items.value = items.value.map((item) => (item.id === updated.id ? { ...item, ...updated } : item));
}

function patch(id, changes) {
    setItem({ id, ...changes });
}

/** the list says which rows it meant, so narrowing it narrows the buttons too */
function checkAll(ids, checked) {
    const wanted = new Set(ids);
    items.value = items.value.map((item) => (wanted.has(item.id) ? { ...item, checked } : item));
}

function isAbort(error) {
    return queue.stopped.value || (error && error.name === 'AbortError');
}

onMounted(async () => {
    try {
        const folders = await postForm(props.loadFoldersUrl, token(), undefined, sentToken.headers);

        items.value = folders.map((folder) => ({
            id: folder.foldername,
            // the name the site owner gave the event. A folder the database does
            // not know has none, so the row falls back to the folder name and
            // leaves the second line to the date alone.
            label: folder.name || folder.foldername,
            // only where it says something the name does not: a lot of events are
            // called exactly like their folder
            subtitle: folder.name && folder.name !== folder.foldername ? folder.foldername : '',
            datetext: folder.datetext || '',
            checked: false,
            // the storage could not read this folder; that is not the result of
            // a run, so no run may clear it
            loadError: folder.error || '',
            status: folder.error ? 'failed' : 'pending',
            message: folder.error || '',
            foldertype: folder.foldertype,
            storage: folder.storage,
            isNew: folder.isNew,
            date: folder.date,
            files: null,
        }));
    } catch (error) {
        loadError.value = error.message;
    } finally {
        loading.value = false;
    }
});

/** Phase one: which files of this event have no thumbnail yet? */
async function scanEvent(item) {
    patch(item.id, { status: 'running', message: '' });

    let answer;

    try {
        answer = await postForm(props.folderSyncUrl, {
            folder: item.id,
            refreshetags: refreshEtags.value ? 'true' : 'false',
            ...token(),
        }, queue.signal(), sentToken.headers);
    } catch (error) {
        patch(item.id, {
            status: isAbort(error) ? 'pending' : 'failed',
            scan: isAbort(error) ? undefined : 'failed',
            message: isAbort(error) ? '' : error.message,
        });
        throw error;
    }

    if (answer.status === 'failed' || answer.status === '') {
        const message = answer.error || props.i18n.COM_EVENTGALLERY_SYNC_EVENT_FAILED;
        patch(item.id, { status: 'failed', scan: 'failed', message });
        throw new Error(message);
    }

    const files = answer.files || [];

    const found = {
        // `scan` keeps what this phase found, which is what the summary counts and
        // lists; the badge below is about the images once the file phase runs
        scan: 'done',
        message: '',
        files: files.map((filename) => ({
            foldername: item.id,
            filename,
            status: 'pending',
            error: '',
        })),
    };

    if (runsFilePhase.value) {
        // this event is not done - runFilePhase() takes the row over at once
        patch(item.id, {
            ...found,
            status: 'done',
            progress: 0,
            detail: plural(props.i18n, 'COM_EVENTGALLERY_THUMBNAILGENERATOR_N_IMAGES_WITHOUT_THUMBNAILS', files.length, files.length),
        });
        return;
    }

    // the search is the whole run: its finding is the state of the row. Missing
    // thumbnails are a yellow badge with the words on it, never a green "done" -
    // that was the look of an event with nothing missing, and the two were told
    // apart only by the small second line.
    if (files.length > 0) {
        patch(item.id, {
            ...found,
            status: 'warning',
            statusText: props.i18n.COM_EVENTGALLERY_THUMBNAILGENERATOR_STATUS_MISSING,
            progress: undefined,
            detail: plural(props.i18n, 'COM_EVENTGALLERY_THUMBNAILGENERATOR_N_IMAGES_WITHOUT_THUMBNAILS', files.length, files.length),
        });
        return;
    }

    patch(item.id, {
        ...found,
        status: 'done',
        progress: 100,
        detail: props.i18n.COM_EVENTGALLERY_THUMBNAILGENERATOR_COMPLETE,
    });
}

/**
 * Reads the state of the given events back off their files.
 *
 * Phase two answers per file, and a batch can hold files of two events, so this
 * runs for the events a batch touched rather than for the whole selection.
 */
function writeBack(foldernames) {
    items.value = items.value.map((item) => {
        if (!foldernames.has(item.id) || !item.files) {
            return item;
        }

        const state = eventStatus(item.files);

        return { ...item, status: state.status, progress: state.progress, detail: progressText(props.i18n, state) };
    });
}

function markBatch(batch, status, message) {
    batch.forEach((file) => {
        file.status = status;
        file.error = message;
    });
    writeBack(new Set(batch.map((file) => file.foldername)));
}

/** Phase two: create the thumbnails of one batch and take the per file result back. */
async function createThumbnails(batch) {
    let answer;

    try {
        answer = await postForm(props.fileSyncUrl, {
            'folder[]': batch.map((file) => file.foldername),
            'file[]': batch.map((file) => file.filename),
            ...token(),
        }, queue.signal(), sentToken.headers);
    } catch (error) {
        if (isAbort(error)) {
            markBatch(batch, 'pending', '');
        } else {
            markBatch(batch, 'failed', error.message);
        }
        throw error;
    }

    const byName = {};
    (answer || []).forEach((one) => {
        byName[one.foldername + '\u0000' + one.filename] = one;
    });

    batch.forEach((file) => {
        const one = byName[file.foldername + '\u0000' + file.filename];

        if (!one) {
            file.status = 'failed';
            file.error = props.i18n.COM_EVENTGALLERY_SYNC_FILE_NO_ANSWER;
            return;
        }

        // until 6.5.0 the screen set every returned file to 'sync' and the task
        // never said otherwise, so a thumbnail which was never created was
        // reported as created
        file.status = one.sync === 'sync' ? 'done' : 'failed';
        file.error = one.error || '';
    });

    writeBack(new Set(batch.map((file) => file.foldername)));
}

async function runEventPhase() {
    activePhase.value = 0;
    await queue.run(selected.value.map((item) => () => scanEvent(item)));
}

async function runFilePhase() {
    activePhase.value = 1;
    // the events take their rows back: from here the badge is about their images
    writeBack(new Set(selected.value.map((item) => item.id)));
    const batches = createBatches(scannedFiles.value, props.fileBatchSize);
    await queue.run(batches.map((batch) => () => createThumbnails(batch)));
}

/**
 * A new run starts from scratch - on every row, not only on the ticked ones.
 *
 * Resetting the selection alone left the last run standing beside the one going
 * on: an event synced a minute ago still said "done" and "214 images
 * unprocessed" although this run does not touch it, and the list contradicted
 * the summary, which only ever counts the selection.
 */
function reset(withFilePhase) {
    result.value = null;
    runsFilePhase.value = withFilePhase;
    items.value = items.value.map((item) => ({
        ...item,
        // a folder the storage could not read failed before any run started, and
        // no run may clear that
        status: item.loadError ? 'failed' : 'pending',
        message: item.loadError || '',
        detail: undefined,
        progress: undefined,
        scan: undefined,
        statusText: undefined,
        files: null,
        // this row belongs to the run which is starting, so it may say it waits
        queued: item.checked,
    }));
}

function freeze() {
    activePhase.value = -1;
    // a stopped run leaves batches half done, and writeBack() would leave those
    // rows saying "running" for good. They go back to waiting - their fill shows
    // how far the run got, which is what the "stopped, N open" summary says too.
    if (queue.stopped.value) {
        items.value = items.value.map((item) => (item.status === 'running' ? { ...item, status: 'pending' } : item));
    }
    result.value = {
        ...liveCounts.value,
        failures: liveFailures.value.slice(),
        note: liveMissingNote.value,
        attention: missing.value.events > 0,
        stopped: queue.stopped.value,
    };
}

async function start() {
    reset(true);

    await runEventPhase();

    if (!queue.stopped.value) {
        await runFilePhase();
    }

    freeze();
}

async function scanOnly() {
    reset(false);

    await runEventPhase();

    freeze();
}
</script>

<template>
  <div id="Thumbnailcreator">
    <div v-if="loadError" class="alert alert-danger" role="alert">{{ loadError }}</div>

    <BatchRun
      :i18n="i18n"
      :phases="phases"
      :active-phase="activePhase"
      :total="counts.total"
      :done="counts.done"
      :failed="counts.failed"
      :running="queue.running.value"
      :can-start="selected.length > 0"
      :start-label="i18n.COM_EVENTGALLERY_THUMBNAILGENERATOR_START_BUTTON"
      :select-hint="i18n.COM_EVENTGALLERY_SYNC_SELECT_AN_EVENT_HINT"
      :secondary-label="i18n.COM_EVENTGALLERY_THUMBNAILGENERATOR_SCAN_ONLY"
      :can-run-secondary="selected.length > 0"
      :failures="failures"
      :note="note"
      :attention="attention"
      :finished="result !== null"
      :stopped="result !== null && result.stopped"
      @start="start"
      @secondary="scanOnly"
      @stop="queue.stop"
    >
      <template #options>
        <!-- the option as the forms show one: the label, the switch, the help below; it is about
             S3 only, so a page without S3 hands no texts for it and shows no switch -->
        <div v-if="i18n.COM_EVENTGALLERY_THUMBNAILGENERATOR_REFRESHETAGS_LABEL" class="form-check form-switch mb-3 eg-batch__option">
          <input
            id="eg-thumbnailgenerator-refreshetags"
            v-model="refreshEtags"
            class="form-check-input"
            type="checkbox"
            role="switch"
            aria-describedby="eg-thumbnailgenerator-refreshetags-help"
            :disabled="queue.running.value"
          />
          <label class="form-check-label" for="eg-thumbnailgenerator-refreshetags">
            {{ i18n.COM_EVENTGALLERY_THUMBNAILGENERATOR_REFRESHETAGS_LABEL }}
          </label>
          <div id="eg-thumbnailgenerator-refreshetags-help" class="form-text">
            {{ i18n.COM_EVENTGALLERY_THUMBNAILGENERATOR_REFRESHETAGS_DESC }}
          </div>
        </div>
      </template>

      <template #items>
        <BatchItemList
          :items="items"
          :sorts="sorts"
          :filters="filters"
          :loading="loading || loadError !== ''"
          :blocked="queue.running.value"
          :i18n="i18n"
          @update:item="setItem"
          @check-all="checkAll($event, true)"
          @check-none="checkAll($event, false)"
        />
      </template>
    </BatchRun>
  </div>
</template>
