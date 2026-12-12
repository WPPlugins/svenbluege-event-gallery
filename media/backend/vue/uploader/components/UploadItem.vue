<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { sprintf } from '../../../js/Sprintf.js';
import { formatBytes } from '../uploadRules';

/**
 * One row of the upload queue: a file, what became of it and what can still be
 * done about it.
 *
 * The row draws itself with the classes of the batch panel (batch.css) so that
 * the upload page looks like the maintenance pages next to it: the same wash
 * behind a running row, the same badge, the same red sentence under a failure.
 * The queue knows eleven states, the stylesheet four - `data-eg-batch-status`
 * carries the one the stylesheet knows, `data-eg-upload-status` the real one.
 */
const props = defineProps({
    item: { type: Object, required: true },
    // the server thumbnail of a done row is loaded only while the queue is idle:
    // for an event without precalculated thumbnails it is made on request, and
    // that would compete with the upload which is running
    showThumb: { type: Boolean, default: false },
    i18n: { type: Object, required: true },
    // the language tag of the page, e.g. 'de-DE': it decides how a size is written
    locale: { type: String, default: '' },
    // the row reads the same on both sides; the prop is here so a list can pass
    // it on without knowing whether a row will ever need it
    client: { type: String, default: 'administrator', validator: (value) => ['administrator', 'site'].includes(value) },
});

const emit = defineEmits(['remove', 'cancel', 'retry', 'overwrite', 'skip']);

const PREFIX = 'COM_EVENTGALLERY_EVENT_UPLOAD_';

// never colour alone: every state has its own icon and its own word
const BADGES = {
    queued: { classes: 'bg-secondary', icon: '', key: 'COM_EVENTGALLERY_BATCHRUN_STATUS_PENDING' },
    checking: { classes: 'bg-secondary', icon: 'icon-refresh', key: PREFIX + 'STATUS_CHECKING' },
    conflict: { classes: 'bg-warning text-dark', icon: 'icon-warning', key: PREFIX + 'STATUS_CONFLICT' },
    fetching: { classes: 'bg-info', icon: 'icon-refresh', key: PREFIX + 'STATUS_FETCHING' },
    uploading: { classes: 'bg-info', icon: 'icon-refresh', key: PREFIX + 'STATUS_UPLOADING' },
    processing: { classes: 'bg-info', icon: 'icon-refresh', key: PREFIX + 'STATUS_PROCESSING' },
    done: { classes: 'bg-success', icon: 'icon-check', key: 'COM_EVENTGALLERY_BATCHRUN_STATUS_DONE' },
    failed: { classes: 'bg-danger', icon: 'icon-warning', key: 'COM_EVENTGALLERY_BATCHRUN_STATUS_FAILED' },
    rejected: { classes: 'bg-danger', icon: 'icon-warning', key: PREFIX + 'STATUS_REJECTED' },
    cancelled: { classes: 'bg-secondary', icon: 'icon-cancel', key: PREFIX + 'STATUS_CANCELLED' },
    skipped: { classes: 'bg-secondary', icon: 'icon-cancel', key: PREFIX + 'STATUS_SKIPPED' },
};

// what batch.css knows: the wash, the spinning icon and the red fill hang on these
const BATCH_STATUS = {
    queued: 'pending',
    cancelled: 'pending',
    checking: 'pending',
    conflict: 'pending',
    skipped: 'pending',
    fetching: 'running',
    uploading: 'running',
    processing: 'running',
    done: 'done',
    failed: 'failed',
    rejected: 'failed',
};

// what can be done with a row in each state, in the order the buttons appear
const ACTIONS = {
    queued: ['remove'],
    fetching: ['cancel'],
    uploading: ['cancel'],
    processing: ['cancel'],
    conflict: ['overwrite', 'skip'],
    failed: ['retry', 'remove'],
    cancelled: ['retry', 'remove'],
    rejected: ['remove'],
    skipped: ['remove'],
    done: [],
    checking: [],
};

const ACTION_KEYS = {
    remove: PREFIX + 'REMOVE',
    cancel: PREFIX + 'CANCEL',
    retry: PREFIX + 'RETRY',
    overwrite: PREFIX + 'OVERWRITE',
    skip: PREFIX + 'SKIP',
};

const SIZE_STATES = ['queued', 'processing', 'done', 'conflict'];

const root = ref(null);
const nameElement = ref(null);

const status = computed(() => props.item.status);
const badge = computed(() => BADGES[status.value] || BADGES.queued);
const batchStatus = computed(() => BATCH_STATUS[status.value] || 'pending');
const actions = computed(() => ACTIONS[status.value] || []);

// a request the server is working on cannot be taken back any more: the button
// stays so the focus is not stranded, but it does nothing
const inert = computed(() => status.value === 'processing');

const text = (key, ...values) => sprintf(props.i18n[key], ...values);

// no language tag means the browser's own notation
const bytes = (value) => formatBytes(value, props.locale || undefined);

const progress = computed(() => {
    const value = Number(props.item.progress);

    return Number.isFinite(value) ? Math.min(100, Math.max(0, value)) : 0;
});

/**
 * The quiet second line: the size, or how much of it has left, and for a done
 * row what the server made of the name.
 */
const meta = computed(() => {
    const item = props.item;
    const parts = [];

    if (status.value === 'uploading') {
        parts.push(text(PREFIX + 'PROGRESS_BYTES', bytes(item.loaded), bytes(item.size)));
    } else if (SIZE_STATES.includes(status.value) && item.size > 0) {
        // a Google row has no size before it is fetched, and "0 B" would be a lie
        parts.push(bytes(item.size));
    }

    if (status.value === 'done') {
        if (item.replaced) {
            parts.push(text(PREFIX + 'REPLACED'));
        } else if (item.filename && item.filename !== item.name) {
            parts.push(text(PREFIX + 'SAVED_AS', item.filename));
        }
    }

    return parts.join(' · ');
});

const showThumbnail = computed(() => props.showThumb && status.value === 'done' && Boolean(props.item.thumbUrl));

const message = computed(() => (['failed', 'rejected', 'conflict'].includes(status.value) ? props.item.message : ''));
const warning = computed(() => (status.value === 'done' ? props.item.warning : ''));

const buttonLabel = (action) => text(PREFIX + 'ACTION_LABEL', text(ACTION_KEYS[action]), props.item.name);

function act(action) {
    if (inert.value) {
        return;
    }
    emit(action, props.item.id);
}

/**
 * A state change can take the focused button away - Cancel goes when a row
 * finishes, and when it fails - and a focus which falls to the body sends a
 * keyboard user back to the top of the page. Whether the focus was in this row
 * has to be looked at before the patch; where it goes can only be decided after.
 */
watch(status, () => {
    const focused = document.activeElement;

    if (!root.value.contains(focused)) {
        return;
    }

    nextTick(() => {
        // Cancel survives the step from uploading to processing: nothing to do
        if (root.value.contains(focused)) {
            return;
        }

        const button = root.value.querySelector('[data-eg-upload-action]');
        (button || nameElement.value).focus();
    });
}, { flush: 'pre' });
</script>

<template>
  <li
    ref="root"
    class="list-group-item eg-batch__item eg-upload__item"
    :style="{ '--eg-batch-progress': progress + '%' }"
    :data-eg-upload-item="item.id"
    :data-eg-upload-name="item.name"
    :data-eg-upload-status="item.status"
    :data-eg-batch-status="batchStatus"
  >
    <img
      v-if="showThumbnail"
      class="eg-upload__thumb"
      :src="item.thumbUrl"
      loading="lazy"
      decoding="async"
      alt=""
      width="48"
      height="48"
      data-eg-upload-thumb
    />

    <div class="eg-upload__body">
      <span ref="nameElement" class="eg-upload__name" tabindex="-1">{{ item.name }}</span>
      <span v-if="meta" class="d-block small text-muted eg-upload__meta" data-eg-upload-meta>{{ meta }}</span>
    </div>

    <span class="badge eg-batch__item-status" :class="badge.classes">
      <span v-if="badge.icon" :class="badge.icon" aria-hidden="true" />
      {{ text(badge.key) }}
    </span>

    <div v-if="actions.length" class="eg-upload__actions">
      <button
        v-for="action in actions"
        :key="action"
        type="button"
        class="btn btn-sm"
        :class="action === 'overwrite' ? 'btn-primary' : 'btn-outline-secondary'"
        :aria-label="buttonLabel(action)"
        :aria-disabled="inert ? 'true' : null"
        :data-eg-upload-action="action"
        @click="act(action)"
      >
        {{ text(ACTION_KEYS[action]) }}
      </button>
    </div>

    <p v-if="message" class="eg-batch__item-message small mb-0" data-eg-upload-message>{{ message }}</p>
    <p v-if="warning" class="eg-upload__warning small mb-0" data-eg-upload-warning>
      {{ text(PREFIX + 'WARNING_PREFIX', warning) }}
    </p>
  </li>
</template>
