<script setup>
import { computed, ref, watch } from 'vue';
import { plural, sprintf } from '../../js/Sprintf.js';

/**
 * The panel the three maintenance screens are built from.
 *
 * It shows what the run is about, which phases it has and how far they got, and
 * it says at the end what happened - the screens used to let the progress bar
 * disappear and leave it at that.
 *
 * It holds no state of its own: the screen owns the queue and passes the numbers
 * in, which keeps this testable without a queue and keeps the queue testable
 * without a mount.
 */
const props = defineProps({
    // [{ label, count, countKey }] in order. countKey names the text of the count ("%s events"),
    // with a _1 text for one ("1 event"): a count followed by a plural word read "1 Events".
    phases: { type: Array, default: () => [] },
    // index of the phase being worked on, or -1
    activePhase: { type: Number, default: -1 },

    total: { type: Number, default: 0 },
    done: { type: Number, default: 0 },
    failed: { type: Number, default: 0 },
    running: { type: Boolean, default: false },

    canStart: { type: Boolean, default: false },
    // the action in the words of the screen ("Synchronise events and images"); Start if empty
    startLabel: { type: String, default: '' },
    // said after a click on a start button while nothing is ticked - never on arrival
    selectHint: { type: String, default: '' },
    // a second, cheaper action; the sync screen offers to only scan for events
    secondaryLabel: { type: String, default: '' },
    canRunSecondary: { type: Boolean, default: false },

    // asks before it starts. The cache screen throws work away.
    destructive: { type: Boolean, default: false },
    // the question, in the words of the screen ("Clear 3 caches (712 MB)?"); the general one if empty
    confirmText: { type: String, default: '' },

    // [{ label, message }] - what did not work, named
    failures: { type: Array, default: () => [] },
    // more lines of the summary which are no failures ("Skipped: .git – not a valid folder name"):
    // one line, or several - the sync also names the events whose folder is gone
    note: { type: [String, Array], default: '' },

    // the run is over and these numbers are its result
    finished: { type: Boolean, default: false },
    // it worked, but it found something the owner has to act on: the summary is
    // yellow, not green, so that a search which found missing thumbnails does not
    // read as "all is well"
    attention: { type: Boolean, default: false },
    // it is over because the user stopped it, not because it ran out of work
    stopped: { type: Boolean, default: false },

    i18n: { type: Object, required: true },
});

const emit = defineEmits(['start', 'secondary', 'stop']);

/**
 * The buttons stay usable while nothing is ticked: a disabled button does not say why. A click
 * then shows the hint instead of starting; ticking something takes it away again.
 */
const showHint = ref(false);
watch(() => props.canStart, (can) => {
    if (can) {
        showHint.value = false;
    }
});

function allowed(can) {
    if (!can) {
        showHint.value = true;
        return false;
    }
    showHint.value = false;
    return true;
}

const handled = computed(() => props.done + props.failed);

const progress = computed(() => (props.total === 0 ? 0 : Math.round((handled.value / props.total) * 100)));

const progressText = computed(() => handled.value + ' / ' + props.total);

const hasFailures = computed(() => props.failed > 0);

/** the lines of `note`, without the empty ones */
const notes = computed(() => (Array.isArray(props.note) ? props.note : [props.note])
    .filter((line) => line !== undefined && line !== null && line !== ''));

const openCount = computed(() => Math.max(0, props.total - handled.value));

const summaryText = computed(() => {
    let key = 'COM_EVENTGALLERY_BATCHRUN_SUMMARY';
    let second = props.failed;

    if (props.stopped) {
        key = 'COM_EVENTGALLERY_BATCHRUN_STOPPED';
        second = openCount.value;
    } else if (hasFailures.value) {
        key = 'COM_EVENTGALLERY_BATCHRUN_SUMMARY_WITH_FAILURES';
    }

    return sprintf(props.i18n[key], props.done, second);
});

/** stopped is not a failure, so it gets its own, neutral box */
const summaryClass = computed(() => {
    if (props.stopped) {
        return 'alert-info';
    }
    return hasFailures.value || props.attention ? 'alert-warning' : 'alert-success';
});

function start() {
    if (!allowed(props.canStart)) {
        return;
    }
    if (props.destructive) {
        const question = props.confirmText || props.i18n.COM_EVENTGALLERY_BATCHRUN_CONFIRM;
        // the component's own way of asking, see ConfirmLink.js: the native dialog
        // exists everywhere and a screen reader announces it without any help.
        // ConfirmLink itself binds on DOMContentLoaded and never sees this button.
        if (question && !window.confirm(question)) {
            return;
        }
    }
    emit('start');
}

function secondary() {
    if (allowed(props.canRunSecondary)) {
        emit('secondary');
    }
}
</script>

<template>
  <div class="card eg-batch" data-eg-batch>
    <div class="card-body">
      <div class="eg-batch__intro">
        <slot name="intro" />
      </div>

      <ol v-if="phases.length > 0" class="eg-batch__phases" data-eg-batch-phases>
        <li
          v-for="(phase, index) in phases"
          :key="phase.label"
          class="eg-batch__phase"
          :class="{ 'eg-batch__phase--active': index === activePhase }"
          :aria-current="index === activePhase ? 'step' : undefined"
        >
          <span class="eg-batch__phase-number" aria-hidden="true">{{ index + 1 }}</span>
          <span class="eg-batch__phase-label">{{ phase.label }}</span>
          <span class="eg-batch__phase-count badge bg-secondary" data-eg-batch-phase-count>
            {{ plural(i18n, phase.countKey, phase.count, phase.count) }}
          </span>
        </li>
      </ol>

      <slot name="options" />

      <!-- no `btn-group`: Start, the scan and Stop are three separate actions,
           not a set of choices which belong in one strip -->
      <div class="eg-batch__controls">
        <button
          type="button"
          class="btn btn-primary"
          data-eg-batch-start
          :disabled="running"
          @click="start"
        >
          {{ startLabel || i18n.COM_EVENTGALLERY_BATCHRUN_START }}
        </button>
        <button
          v-if="secondaryLabel"
          type="button"
          class="btn btn-secondary"
          data-eg-batch-secondary
          :disabled="running"
          @click="secondary"
        >
          {{ secondaryLabel }}
        </button>
        <!-- yellow only while there is something to stop -->
        <button
          type="button"
          class="btn"
          :class="running ? 'btn-warning' : 'btn-outline-secondary'"
          data-eg-batch-stop
          :disabled="!running"
          @click="$emit('stop')"
        >
          {{ i18n.COM_EVENTGALLERY_BATCHRUN_STOP }}
        </button>
      </div>
      <p v-if="showHint && selectHint" class="eg-batch__hint text-danger" role="alert" data-eg-batch-hint>{{ selectHint }}</p>

      <div v-if="running || handled > 0" class="eg-batch__progress" data-eg-batch-progress>
        <div class="progress" role="progressbar"
             :aria-valuenow="handled"
             aria-valuemin="0"
             :aria-valuemax="total"
             :aria-label="i18n.COM_EVENTGALLERY_BATCHRUN_PROGRESS_LABEL">
          <div class="progress-bar" :style="{ width: progress + '%' }" />
        </div>
        <p class="small text-muted mb-0" data-eg-batch-progress-text>{{ progressText }}</p>
      </div>

      <div
        v-if="finished"
        class="alert mt-3"
        :class="summaryClass"
        role="status"
        aria-live="polite"
        data-eg-batch-summary
      >
        <p class="mb-0">{{ summaryText }}</p>
        <ul v-if="failures.length > 0" class="mb-0 mt-2">
          <li v-for="(failure, index) in failures" :key="index" data-eg-batch-failure>
            <strong>{{ failure.label }}</strong>
            <template v-if="failure.message"> &ndash; {{ failure.message }}</template>
          </li>
        </ul>
        <p v-for="(line, index) in notes" :key="'note-' + index" class="mb-0 mt-2" data-eg-batch-note>{{ line }}</p>
      </div>
    </div>

    <slot name="items" />
  </div>
</template>
