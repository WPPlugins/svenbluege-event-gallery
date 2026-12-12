<script setup>
import { computed } from 'vue';
import { sprintf } from '../../../js/Sprintf.js';
import { formatBytes } from '../uploadRules';
import { summarySentence } from '../uploadTexts';

/**
 * The card around the upload queue: how far the run has got, what can be done
 * with the whole queue, why it stopped, what it asks and what came out of it.
 *
 * It is the upload counterpart of BatchRun.vue and holds no state of its own:
 * the screen owns useUploadQueue() and passes its numbers in, which keeps this
 * testable without a queue and the queue testable without a mount. The rows come
 * through the default slot, which sits next to `.card-body` and not inside it,
 * because a flush list group in a card is meant to reach both card edges.
 */
const props = defineProps({
    // the `counts` of the queue: { queued, checking, conflict, active, done, failed, cancelled, rejected, skipped }
    counts: { type: Object, default: () => ({}) },
    // the `progress` of the queue: { files, handled, percent, loaded, total, known }
    progress: { type: Object, default: () => ({}) },
    // files wait or are on their way
    busy: { type: Boolean, default: false },
    // false, or why the queue stopped on its own: 'session' | 'network'
    paused: { type: [Boolean, String], default: false },
    // the `result` of the last run: { uploaded, failed, cancelled, rejected, skipped, kind, indexWarning }, or null
    result: { type: Object, default: null },
    // where the summary points to; nothing, and there is no link
    doneUrl: { type: String, default: '' },
    // Smart Search, where the index is built again; only for somebody in the back end who may open it
    searchIndexUrl: { type: String, default: '' },
    eventName: { type: String, default: '' },
    // 'administrator' | 'site' - decides which link the summary offers
    client: { type: String, default: 'administrator' },
    // the language tag of the page, e.g. 'de-DE': the bytes are written in its
    // notation and not in the browser's, see formatBytes()
    locale: { type: String, default: '' },
    i18n: { type: Object, required: true },
});

const emit = defineEmits(['cancel-all', 'retry-open', 'clear-finished', 'resume', 'overwrite-all', 'skip-all']);

const text = (key, ...values) => sprintf(props.i18n['COM_EVENTGALLERY_EVENT_UPLOAD_' + key], ...values);

const count = (name) => Number(props.counts[name]) || 0;

const percent = computed(() => Number(props.progress.percent) || 0);

const handled = computed(() => Number(props.progress.handled) || 0);

/**
 * "3 of 12 files · 4.2 MB of 18.0 MB". The bytes are left out while a file
 * without a size is in the run - a Google item has none before it is fetched,
 * and a total which changes with every fetch would count backwards.
 */
const progressText = computed(() => {
    const files = text('PROGRESS_FILES', handled.value, Number(props.progress.files) || 0);

    if (!props.progress.known) {
        return files;
    }

    const bytes = (value) => formatBytes(value, props.locale);

    return files + ' · ' + text('PROGRESS_BYTES', bytes(props.progress.loaded), bytes(props.progress.total));
});

const showProgress = computed(() => props.busy || handled.value > 0);

const retryCount = computed(() => count('failed') + count('cancelled'));

const retryLabel = computed(() => text(count('cancelled') > 0 ? 'RETRY_FAILED_AND_CANCELLED' : 'RETRY_FAILED', retryCount.value));

const nothingToClear = computed(() => count('done') + count('cancelled') + count('rejected') + count('skipped') === 0);

const pausedText = computed(() => text(props.paused === 'session' ? 'PAUSED_SESSION' : 'PAUSED_NETWORK'));

// the summary of a run which is over; while files wait, the numbers are not final
const summary = computed(() => (props.busy ? null : props.result));

/** a cancelled run is not a failed one, so it gets its own, neutral box */
const summaryClass = computed(() => {
    if (summary.value.kind === 'warning') {
        return 'alert-warning';
    }
    return summary.value.kind === 'info' ? 'alert-info' : 'alert-success';
});

// one source for the sentence: the live region of the screen says the same
const summaryText = computed(() => summarySentence(props.i18n, summary.value, props.eventName));

// the back end has a list of the files, the site only the event
const doneLinkText = computed(() => text(props.client === 'administrator' ? 'DONE_LINK_FILES' : 'DONE_LINK_BACK'));
</script>

<template>
  <section class="card eg-batch" aria-labelledby="eg-upload-queue-title" data-eg-upload-panel>
    <div class="card-body">
      <h2 id="eg-upload-queue-title" class="h5">{{ text('QUEUE_LABEL') }}</h2>

      <!-- no role: the pause comes with the failed row, which the list already
           shows, and a second announcement of the same thing helps nobody -->
      <div v-if="paused" class="alert alert-warning" :data-eg-upload-paused="paused">
        <p class="mb-2">{{ pausedText }}</p>
        <button type="button" class="btn btn-primary" data-eg-upload-resume @click="emit('resume')">
          {{ text('RESUME') }}
        </button>
      </div>

      <!-- no role either: every row which asks carries its own two buttons -->
      <div v-if="count('conflict') > 0" class="alert alert-warning" data-eg-upload-conflicts>
        <p class="mb-2">{{ text('CONFLICTS', count('conflict')) }}</p>
        <button type="button" class="btn btn-primary" data-eg-upload-overwrite-all @click="emit('overwrite-all')">
          {{ text('OVERWRITE_ALL') }}
        </button>
        <button type="button" class="btn btn-secondary" data-eg-upload-skip-all @click="emit('skip-all')">
          {{ text('SKIP_ALL') }}
        </button>
      </div>

      <!-- the width lives in a custom property upload.css reads, not in an
           inline width: that keeps the transition and the reduced-motion rule in
           the stylesheet where they belong -->
      <div
        v-if="showProgress"
        class="eg-batch__progress eg-upload__progress mb-3"
        :style="{ '--eg-upload-progress': percent + '%' }"
        data-eg-upload-progress
      >
        <div
          class="progress"
          role="progressbar"
          :aria-label="text('PROGRESS_LABEL')"
          aria-valuemin="0"
          aria-valuemax="100"
          :aria-valuenow="percent"
          :aria-valuetext="progressText"
        >
          <div class="progress-bar" />
        </div>
        <p class="small text-muted mb-0" data-eg-upload-progress-text>{{ progressText }}</p>
      </div>

      <!-- no `btn-group`: separate actions, not a set of choices -->
      <div class="eg-batch__controls">
        <button
          type="button"
          class="btn btn-warning"
          data-eg-upload-cancel-all
          :disabled="!busy"
          @click="emit('cancel-all')"
        >
          {{ text('CANCEL_ALL') }}
        </button>
        <button
          v-if="retryCount > 0"
          type="button"
          class="btn btn-secondary"
          data-eg-upload-retry-open
          @click="emit('retry-open')"
        >
          {{ retryLabel }}
        </button>
        <button
          type="button"
          class="btn btn-secondary"
          data-eg-upload-clear
          :disabled="nothingToClear"
          @click="emit('clear-finished')"
        >
          {{ text('CLEAR_FINISHED') }}
        </button>
      </div>

      <!-- no role: the screen announces the end of a run itself, in one place,
           so that the summary is not read twice -->
      <div v-if="summary" class="alert mt-3" :class="summaryClass" :data-eg-upload-summary="summary.kind">
        <p class="mb-0">{{ summaryText }}</p>
        <a v-if="doneUrl" class="eg-upload__summary-link" :href="doneUrl" data-eg-upload-done-link>
          {{ doneLinkText }}
        </a>
      </div>

      <!-- the files are stored, so the summary keeps its kind; the index is a matter of its
           own, said once per run and not in every row. The screen announces it with the summary -->
      <div v-if="summary && summary.indexWarning" class="alert alert-warning mt-3" data-eg-upload-index-warning>
        <p class="mb-0">{{ summary.indexWarning }}</p>
        <a v-if="searchIndexUrl" class="eg-upload__summary-link" :href="searchIndexUrl" data-eg-upload-search-index-link>
          {{ text('SEARCH_INDEX_LINK') }}
        </a>
      </div>
    </div>

    <slot />
  </section>
</template>
