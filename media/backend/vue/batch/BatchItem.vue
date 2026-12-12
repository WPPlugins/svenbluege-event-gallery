<script setup>
import { computed } from 'vue';

/**
 * One item of a batch run: an event, a file or a cache entry.
 *
 * The checkbox is bound to a label instead of the row carrying a click handler.
 * The rows of the three screens used to do both - `@click` on the `<li>` and
 * `v-model` on the checkbox inside it - so a click on the checkbox itself
 * toggled twice and did nothing at all; only clicking beside it worked.
 */
const props = defineProps({
    item: { type: Object, required: true },
    // while a run is going the selection is fixed
    blocked: { type: Boolean, default: false },
    i18n: { type: Object, required: true },
});

defineEmits(['update:checked']);

const inputId = computed(() => 'eg-batch-item-' + String(props.item.id).replace(/[^A-Za-z0-9_-]/g, '_'));

const status = computed(() => props.item.status || 'pending');

/**
 * The quiet second line of a row.
 *
 * An event is called by the name its owner gave it, so the folder it lives in
 * and the date it happened belong underneath - the same three things the events
 * list shows. `detail` is what the run has to say about the row ("124 of 340
 * images"), and it joins them rather than replacing them.
 */
const meta = computed(() => [props.item.subtitle, props.item.datetext, props.item.detail]
    .filter((part) => part !== undefined && part !== null && part !== '')
    .join(' · '));

// Before anything has run, every row would carry a "waiting" badge - a state
// nobody asked about yet. A row a run has taken on does say that it waits, so
// that a reset is visible even on a list short enough for every row to start in
// the same tick; a row which is not part of the run says nothing.
const showStatus = computed(() => status.value !== 'pending' || props.item.queued === true);

/**
 * The words of the badge.
 *
 * `warning` is the state of a row which worked but found something the owner has
 * to act on - an event whose thumbnails are missing after a search. The panel has
 * a general word for it; a screen says it in its own words through `statusText`
 * ("thumbnails missing"), because the general word says less than the row knows.
 */
const statusLabel = computed(() => {
    if (status.value === 'warning' && props.item.statusText) {
        return props.item.statusText;
    }
    const keys = {
        pending: 'COM_EVENTGALLERY_BATCHRUN_STATUS_PENDING',
        running: 'COM_EVENTGALLERY_BATCHRUN_STATUS_RUNNING',
        done: 'COM_EVENTGALLERY_BATCHRUN_STATUS_DONE',
        failed: 'COM_EVENTGALLERY_BATCHRUN_STATUS_FAILED',
        warning: 'COM_EVENTGALLERY_BATCHRUN_STATUS_WARNING',
    };
    return props.i18n[keys[status.value]] || status.value;
});

// never colour alone: every state carries its own icon and its own words
const statusIcon = computed(() => ({
    pending: '',
    running: 'icon-refresh',
    done: 'icon-check',
    failed: 'icon-warning',
    warning: 'icon-exclamation',
}[status.value]));

/**
 * How far the run has got with this row, as the width of the green wash behind
 * it. Only the two event screens know a fraction - the others set it to 100 when
 * a row is done, so that a finished row looks finished everywhere.
 */
const fill = computed(() => {
    const value = Number(props.item.progress);

    if (!Number.isFinite(value) || value <= 0) {
        return null;
    }

    return { '--eg-batch-progress': Math.min(100, value) + '%' };
});

const badgeClass = computed(() => ({
    pending: 'bg-secondary',
    running: 'bg-info',
    done: 'bg-success',
    failed: 'bg-danger',
    // Bootstrap's yellow is light; without the dark text the word would be lost on it
    warning: 'bg-warning text-dark',
}[status.value]));
</script>

<template>
  <li
    class="list-group-item eg-batch__item"
    :data-eg-batch-item="item.id"
    :data-eg-batch-status="status"
    :style="fill"
  >
    <div class="form-check eg-batch__item-check">
      <input
        :id="inputId"
        class="form-check-input"
        type="checkbox"
        :checked="item.checked"
        :disabled="blocked"
        @change="$emit('update:checked', $event.target.checked)"
      />
      <label class="form-check-label" :for="inputId">
        {{ item.label }}
        <span v-if="meta" class="d-block small text-muted" data-eg-batch-meta>{{ meta }}</span>
      </label>
    </div>

    <span v-if="showStatus" class="badge eg-batch__item-status" :class="badgeClass">
      <span v-if="statusIcon" :class="statusIcon" aria-hidden="true" />
      {{ statusLabel }}
    </span>

    <p v-if="item.message" class="eg-batch__item-message small mb-0">{{ item.message }}</p>
  </li>
</template>
