<script setup>
import { computed, ref } from 'vue';
import BatchRun from '../batch/BatchRun.vue';
import BatchItemList from '../batch/BatchItemList.vue';
import { useBatchQueue, postForm, tokenOf } from '../batch/useBatchQueue';
import { formatBytes } from '../batch/formatBytes';
import { sprintf } from '../../js/Sprintf.js';

/**
 * Clear Cache.
 *
 * One phase, and the items come with the page instead of being fetched: the
 * template already knows every cache folder, how many files it holds and how
 * large it is, and puts them into data-elements-json.
 *
 * This is the one screen which throws work away, so it asks before it starts.
 */
const props = defineProps({
    i18n: { type: Object, required: true },
    cacheClearUrl: { type: String, required: true },
    csrfToken: { type: String, required: true },
    // the header the token travels in (data-token-header); none: the body field
    tokenHeader: { type: String, default: '' },
    elementsJson: { type: String, default: '[]' },
    groupsJson: { type: String, default: '[]' },
});

// one lane: emptying a cache is disk work, and there is no point in asking the
// file system to delete four folders at the same time
const queue = useBatchQueue(1);

const groups = computed(() => JSON.parse(props.groupsJson).map((group) => ({
    name: group.name,
    label: group.displayname,
})));

const items = ref(JSON.parse(props.elementsJson)
    // an entry with nothing in it has nothing to clear
    .filter((element) => element.count > 0)
    .map((element, index) => ({
        id: element.group + '/' + element.value,
        // the name of the cache kind repeats in the heading above the group
        label: element.name,
        detail: element.count + ' / ' + element.size,
        group: element.group,
        value: element.value,
        bytes: element.bytes,
        checked: false,
        status: 'pending',
        message: '',
        index,
    })));

/**
 * The image cache holds one folder per event, so this list is as long as the
 * event list on a large site. Ordering it by size is what one wants here: the
 * folder worth emptying is the large one, not the one whose name starts with A.
 */
const sorts = [
    { key: 'size-desc', label: props.i18n.COM_EVENTGALLERY_BATCHRUN_SORT_SIZE_DESC, compare: (a, b) => b.bytes - a.bytes },
    { key: 'size-asc', label: props.i18n.COM_EVENTGALLERY_BATCHRUN_SORT_SIZE_ASC, compare: (a, b) => a.bytes - b.bytes },
    { key: 'name-asc', label: props.i18n.COM_EVENTGALLERY_BATCHRUN_SORT_NAME_ASC, compare: (a, b) => a.label.localeCompare(b.label) },
    { key: 'name-desc', label: props.i18n.COM_EVENTGALLERY_BATCHRUN_SORT_NAME_DESC, compare: (a, b) => b.label.localeCompare(a.label) },
];

const result = ref(null);

const selected = computed(() => items.value.filter((item) => item.checked));

const liveFailures = computed(() => selected.value
    .filter((item) => item.status === 'failed')
    .map((item) => ({ label: item.label, message: item.message || '' })));

const liveCounts = computed(() => ({
    total: selected.value.length,
    done: selected.value.filter((item) => item.status === 'done').length,
    failed: liveFailures.value.length,
}));

const counts = computed(() => result.value || liveCounts.value);

/** "Clear 3 caches (712 MB)?" - what the click throws away, before it does */
const confirmText = computed(() => {
    const bytes = selected.value.reduce((sum, item) => sum + (Number(item.bytes) || 0), 0);
    const key = selected.value.length === 1 ? 'COM_EVENTGALLERY_CLEAR_CACHE_CONFIRM_1' : 'COM_EVENTGALLERY_CLEAR_CACHE_CONFIRM';

    return sprintf(props.i18n[key], selected.value.length, formatBytes(bytes));
});
const failures = computed(() => (result.value ? result.value.failures : liveFailures.value));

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

async function clearOne(item) {
    patch(item.id, { status: 'running', message: '' });

    const sent = tokenOf(props.csrfToken, props.tokenHeader);
    // the task takes the cache kind as the name and the entry as its value
    const fields = { [item.group]: item.value, ...sent.fields };

    try {
        await postForm(props.cacheClearUrl, fields, queue.signal(), sent.headers);
    } catch (error) {
        patch(item.id, { status: isAbort(error) ? 'pending' : 'failed', message: isAbort(error) ? '' : error.message });
        throw error;
    }

    // one entry is one request here, so there is no fraction to show - a cleared
    // row is simply full, so that a finished row looks the same on all three screens
    patch(item.id, { status: 'done', message: '', progress: 100, detail: props.i18n.COM_EVENTGALLERY_CLEAR_CACHE_EMPTIED });
}

async function start() {
    result.value = null;
    // every row, not only the ticked ones: a row which is not part of this run
    // must not keep the badge of the last one. `detail` is left alone - "emptied"
    // stays true for a folder which was emptied.
    items.value = items.value.map((item) => ({
        ...item,
        status: 'pending',
        message: '',
        progress: undefined,
        queued: item.checked,
    }));

    await queue.run(selected.value.map((item) => () => clearOne(item)));

    result.value = { ...liveCounts.value, failures: liveFailures.value.slice(), stopped: queue.stopped.value };
}
</script>

<template>
  <div id="Cacheclear">
    <BatchRun
      :i18n="i18n"
      :total="counts.total"
      :done="counts.done"
      :failed="counts.failed"
      :running="queue.running.value"
      :can-start="selected.length > 0"
      :start-label="i18n.COM_EVENTGALLERY_CLEAR_CACHE_START_BUTTON"
      :select-hint="i18n.COM_EVENTGALLERY_CLEAR_CACHE_SELECT_HINT"
      destructive
      :confirm-text="confirmText"
      :failures="failures"
      :finished="result !== null"
      :stopped="result !== null && result.stopped"
      @start="start"
      @stop="queue.stop"
    >
      <template #items>
        <BatchItemList
          :items="items"
          :groups="groups"
          :sorts="sorts"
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
