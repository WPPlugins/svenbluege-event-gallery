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
 * Sync Database.
 *
 * Two phases, always both: read the folders and find out which of their files the
 * database does not know about yet, then read those files and write their
 * metadata. The file phase is the expensive one - for an S3 event every original
 * is downloaded to be measured - which is why it is cut into batches. There is no
 * run of the first phase alone: it left events whose images had no dimensions,
 * and a site cannot lay those out (#2141).
 *
 * Everything about running, counting and stopping lives in the batch panel and
 * the queue; what is here is what makes this screen the sync screen.
 */
const props = defineProps({
    i18n: { type: Object, required: true },
    loadFoldersUrl: { type: String, required: true },
    fileSyncUrl: { type: String, required: true },
    folderSyncUrl: { type: String, required: true },
    csrfToken: { type: String, required: true },
    // the header the token travels in (data-token-header); none: the body field
    tokenHeader: { type: String, default: '' },
    fileBatchSize: { type: [Number, String], default: 25 },
    maxParallelRequests: { type: [Number, String], default: 4 },
});

const queue = useBatchQueue(props.maxParallelRequests);

/** the events, as the panel shows them; each carries the files of its last scan */
const items = ref([]);
/** directories the scan left out: their name is no plain folder name, so they become no event */
const skipped = ref([]);
const activePhase = ref(-1);
const loading = ref(true);
const loadError = ref('');

/**
 * The result of the last run, frozen.
 *
 * Everything below is derived from the selection, and the selection stays usable
 * once a run is over. Without freezing, unticking the one event which failed
 * would silently turn "Done. 11 processed, 1 failed" into a green "Done. 11
 * processed" and empty the list of failures - the only place a file error is
 * visible at all.
 */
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

/**
 * One count over the whole run, not one per phase.
 *
 * A run is so many events plus so many files, and the total grows by the number
 * of files once the scan knows it. Counting per
 * phase would make the summary at the end report on the phase which happened to
 * be last, and its number of failures would not match the list below it.
 */
const liveCounts = computed(() => {
    const events = selected.value;
    const files = scannedFiles.value;

    return {
        total: events.length + files.length,
        done: events.filter((item) => item.scan === 'done').length
            + files.filter((file) => file.status === 'done').length,
        failed: liveFailures.value.length,
    };
});

const counts = computed(() => result.value || liveCounts.value);
const failures = computed(() => (result.value ? result.value.failures : liveFailures.value));

const phases = computed(() => [
    {
        label: props.i18n.COM_EVENTGALLERY_SYNC_PHASE_EVENTS,
        count: selected.value.length,
        countKey: 'COM_EVENTGALLERY_BATCHRUN_N_EVENTS',
    },
    {
        label: props.i18n.COM_EVENTGALLERY_SYNC_PHASE_IMAGES,
        count: scannedFiles.value.length,
        countKey: 'COM_EVENTGALLERY_BATCHRUN_N_IMAGES',
    },
]);

/** said at the end of a run, in one line */
const skippedNote = computed(() => (skipped.value.length > 0
    ? sprintf(props.i18n.COM_EVENTGALLERY_SYNC_SKIPPED, skipped.value.join(', '))
    : ''));

/**
 * What the server says about an event whose folder is gone, and the words for it.
 *
 * The sync deletes no event. It unpublishes an event whose folder is missing
 * ("unpublished") and leaves one alone which is unpublished already ("missing").
 * Neither is a failure and neither is an ordinary "done": the row says it in its
 * second line, and the summary names the events - the site owner has to know
 * which events left the site, and that nothing was deleted.
 */
const GONE = {
    unpublished: 'COM_EVENTGALLERY_SYNC_UNPUBLISHED',
    missing: 'COM_EVENTGALLERY_SYNC_FOLDER_MISSING',
};

/** one line per kind, each naming its events by their folders */
const goneNotes = computed(() => Object.keys(GONE)
    .map((kind) => [kind, selected.value.filter((item) => item.gone === kind).map((item) => item.id)])
    .filter(([, folders]) => folders.length > 0)
    .map(([kind, folders]) => sprintf(props.i18n[GONE[kind]], folders.join(', '))));

/**
 * What the server left out of an event and why, in its own sentences: a file which
 * got no row because the event has its name in another spelling. The event is synced
 * all the same, so this is no failure - but the owner has to learn of the file.
 */
const fileNotes = computed(() => selected.value.flatMap((item) => item.notes || []));

/** the lines of the summary which are no failures */
const liveNotes = computed(() => [skippedNote.value, ...goneNotes.value, ...fileNotes.value].filter((line) => line !== ''));
const notes = computed(() => (result.value ? result.value.notes : liveNotes.value));

const sorts = computed(() => eventSorts(props.i18n));
const filters = computed(() => eventFilters(props.i18n, items.value));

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

/** a request the user stopped is not a failure - the queue says so, the screen has to agree */
function isAbort(error) {
    return queue.stopped.value || (error && error.name === 'AbortError');
}

onMounted(async () => {
    try {
        const folders = await postForm(props.loadFoldersUrl, token(), undefined, sentToken.headers);

        skipped.value = folders.filter((folder) => folder.skipped).map((folder) => folder.foldername);
        items.value = folders.filter((folder) => !folder.skipped).map((folder) => ({
            id: folder.foldername,
            // the name the site owner gave the event. A folder the database does
            // not know has none, so the row falls back to the folder name and
            // leaves the second line to the date alone.
            label: folder.name || folder.foldername,
            // only where it says something the name does not: a lot of events are
            // called exactly like their folder
            subtitle: folder.name && folder.name !== folder.foldername ? folder.foldername : '',
            datetext: folder.datetext || '',
            checked: !folder.error && folder.isNew,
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

/**
 * Phase one: ask the server which files of an event need to be looked at.
 */
async function scanEvent(item) {
    patch(item.id, { status: 'running', message: '' });

    let answer;

    try {
        answer = await postForm(props.folderSyncUrl, {
            folder: item.id,
            foldertype: item.foldertype,
            ...token(),
        }, queue.signal(), sentToken.headers);
    } catch (error) {
        // stopping is not failing: put the event back where it was
        patch(item.id, {
            status: isAbort(error) ? 'pending' : 'failed',
            scan: isAbort(error) ? undefined : 'failed',
            message: isAbort(error) ? '' : error.message,
        });
        throw error;
    }

    // the task reports "failed" with a reason when the storage could not be read
    if (answer.status === 'failed' || answer.status === '') {
        const message = answer.error || props.i18n.COM_EVENTGALLERY_SYNC_EVENT_FAILED;
        patch(item.id, { status: 'failed', scan: 'failed', message });
        throw new Error(message);
    }

    // the folder of the event is gone: nothing to read, and nothing was deleted
    if (GONE[answer.status]) {
        patch(item.id, {
            status: 'done',
            scan: 'done',
            progress: 100,
            message: '',
            files: [],
            gone: answer.status,
            detail: sprintf(props.i18n[GONE[answer.status]], item.id),
        });
        return;
    }

    const files = answer.files || [];

    patch(item.id, {
        // the file phase is still ahead, so this event is not done yet -
        // runFilePhase() takes the row over below
        status: 'done',
        // the badge is taken over by the file phase below; `scan` keeps what this
        // phase found, which is what the summary counts and lists
        scan: 'done',
        progress: 0,
        message: '',
        notes: answer.notes || [],
        files: files.map((filename) => ({
            foldername: item.id,
            filename,
            status: 'pending',
            error: '',
        })),
        detail: plural(props.i18n, 'COM_EVENTGALLERY_SYNC_N_IMAGES_UNPROCESSED', files.length, files.length),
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
        // an event whose folder is gone has no images to report on: its row keeps what it says
        if (!foldernames.has(item.id) || !item.files || item.gone) {
            return item;
        }

        const state = eventStatus(item.files);

        return { ...item, status: state.status, progress: state.progress, detail: progressText(props.i18n, state) };
    });
}

/** marks every file of a batch, used when the whole request failed */
function markBatch(batch, status, message) {
    batch.forEach((file) => {
        file.status = status;
        file.error = message;
    });
    writeBack(new Set(batch.map((file) => file.foldername)));
}

/**
 * Phase two: read one batch of files and take the per file result back.
 */
async function syncFileBatch(batch) {
    let answer;

    try {
        answer = await postForm(props.fileSyncUrl, {
            'folder[]': batch.map((file) => file.foldername),
            'file[]': batch.map((file) => file.filename),
            ...token(),
        }, queue.signal(), sentToken.headers);
    } catch (error) {
        // Without this the whole batch stayed 'pending': it counted in the total,
        // in neither done nor failed, and the run still reported a green success.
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
            // the answer said nothing about this file - it must not stay pending
            file.status = 'failed';
            file.error = props.i18n.COM_EVENTGALLERY_SYNC_FILE_NO_ANSWER;
            return;
        }

        file.status = one.sync === 'sync' ? 'done' : 'failed';
        file.error = one.error || '';
    });

    writeBack(new Set(batch.map((file) => file.foldername)));
}

/**
 * A folder the database does not know becomes an event when its request arrives,
 * and that event goes behind the last one. Sent through the lanes, new folders
 * arrived in an order of their own, so the same folders gave another order of
 * events with every run. They go first and one at a time, in the order of the
 * list the server sent; the events the database knows follow through the lanes.
 */
async function runEventPhase() {
    activePhase.value = 0;
    const fresh = selected.value.filter((item) => item.isNew);
    const known = selected.value.filter((item) => !item.isNew);
    await queue.run([...fresh, ...known].map((item) => () => scanEvent(item)), fresh.length);
}

async function runFilePhase() {
    activePhase.value = 1;
    // the events take their rows back: from here the badge is about their images
    writeBack(new Set(selected.value.map((item) => item.id)));
    const batches = createBatches(scannedFiles.value, props.fileBatchSize);
    await queue.run(batches.map((batch) => () => syncFileBatch(batch)));
}

/**
 * A new run starts from scratch - on every row, not only on the ticked ones.
 *
 * Resetting the selection alone left the last run standing beside the one going
 * on: an event synced a minute ago still said "done" and "214 images
 * unprocessed" although this run does not touch it, and the list contradicted
 * the summary, which only ever counts the selection.
 */
function reset() {
    result.value = null;
    items.value = items.value.map((item) => ({
        ...item,
        // a folder the storage could not read failed before any run started, and
        // no run may clear that
        status: item.loadError ? 'failed' : 'pending',
        message: item.loadError || '',
        detail: undefined,
        progress: undefined,
        scan: undefined,
        gone: undefined,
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
    result.value = { ...liveCounts.value, failures: liveFailures.value.slice(), notes: liveNotes.value.slice(), stopped: queue.stopped.value };
}

async function start() {
    reset();

    await runEventPhase();

    if (!queue.stopped.value) {
        await runFilePhase();
    }

    freeze();
}
</script>

<template>
  <div id="Filesync">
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
      :start-label="i18n.COM_EVENTGALLERY_SYNC_START_BUTTON"
      :select-hint="i18n.COM_EVENTGALLERY_SYNC_SELECT_AN_EVENT_HINT"
      :failures="failures"
      :note="notes"
      :finished="result !== null"
      :stopped="result !== null && result.stopped"
      @start="start"
      @stop="queue.stop"
    >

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
