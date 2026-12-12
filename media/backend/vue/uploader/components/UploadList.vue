<script setup>
import { computed, nextTick, ref } from 'vue';
import UploadItem from './UploadItem.vue';
import { visibleRows } from '../uploadRows';
import { sprintf } from '../../../js/Sprintf.js';

/**
 * The rows of the upload queue, in the order the files were added.
 *
 * A long queue is shown through the window of uploadRows.js: the rows which
 * are not drawn are counted in a line each, and one button opens the whole list.
 * The list does not announce anything - the panel above it has the progress bar
 * for that - and it moves the focus only when a row action took the focused
 * button away.
 */
const props = defineProps({
    items: { type: Array, default: () => [] },
    // the queue is not busy: only then a done row may ask the server for its thumbnail
    idle: { type: Boolean, default: false },
    i18n: { type: Object, required: true },
    // the language tag of the page, handed on to the rows for their sizes
    locale: { type: String, default: '' },
    client: { type: String, default: 'administrator' },
});

const emit = defineEmits(['remove', 'cancel', 'retry', 'overwrite', 'skip', 'focus-select']);

const PREFIX = 'COM_EVENTGALLERY_EVENT_UPLOAD_';

const expanded = ref(false);
const list = ref(null);

const view = computed(() => visibleRows(props.items, { expanded: expanded.value }));
const rows = computed(() => view.value.rows);
const hidden = computed(() => view.value.hidden);

// the three lines under the rows, only those which have something to count
const notes = computed(() => [
    { kind: 'finished', key: PREFIX + 'MORE_FINISHED', count: hidden.value.finished },
    { kind: 'waiting', key: PREFIX + 'MORE_WAITING', count: hidden.value.waiting },
    { kind: 'attention', key: PREFIX + 'MORE_ATTENTION', count: hidden.value.attention },
].filter((note) => note.count > 0));

// "Show fewer" stays while the list is open, or nobody could close it again
const showToggle = computed(() => expanded.value || notes.value.length > 0);

const text = (key, ...values) => sprintf(props.i18n[key], ...values);

/** the first action button of the rendered row with this id, if both exist */
function actionOf(id) {
    const row = Array.from(list.value.querySelectorAll('[data-eg-upload-item]'))
        .find((element) => element.getAttribute('data-eg-upload-item') === String(id));

    return row ? row.querySelector('[data-eg-upload-action]') : null;
}

/**
 * Remove takes the focused button and its whole row away. The focus goes to the
 * next row which still has something to press, else to the nearest one before,
 * else the page is asked to put it on the select button - never to the body,
 * which would send a keyboard user back to the top of the page.
 *
 * The neighbours are noted before the parent has acted on the event, and looked
 * up after the DOM has followed: a row which is gone by then is simply skipped.
 */
function remove(id) {
    const ids = rows.value.map((row) => row.id);
    const index = ids.indexOf(id);
    const after = ids.slice(index + 1);
    const before = ids.slice(0, index).reverse();

    emit('remove', id);

    nextTick(() => {
        const candidates = after.concat(before).map(actionOf);
        const button = candidates.find((one) => one !== null);

        if (button) {
            button.focus();
        } else {
            emit('focus-select');
        }
    });
}
</script>

<template>
  <div class="eg-batch__items">
    <ul
      ref="list"
      class="list-group list-group-flush eg-batch__list eg-upload__list"
      :aria-label="text(PREFIX + 'QUEUE_LABEL')"
      data-eg-upload-list
    >
      <UploadItem
        v-for="item in rows"
        :key="item.id"
        :item="item"
        :show-thumb="idle"
        :i18n="i18n"
        :locale="locale"
        :client="client"
        @remove="remove"
        @cancel="emit('cancel', $event)"
        @retry="emit('retry', $event)"
        @overwrite="emit('overwrite', $event)"
        @skip="emit('skip', $event)"
      />

      <li
        v-for="note in notes"
        :key="note.kind"
        class="list-group-item eg-upload__more"
        :data-eg-upload-more="note.kind"
      >
        {{ text(note.key, note.count) }}
      </li>

      <li v-if="showToggle" class="list-group-item eg-upload__more">
        <button
          type="button"
          class="btn btn-sm btn-link p-0"
          :aria-expanded="expanded ? 'true' : 'false'"
          data-eg-upload-show-all
          @click="expanded = !expanded"
        >
          {{ text(PREFIX + (expanded ? 'SHOW_FEWER' : 'SHOW_ALL')) }}
        </button>
      </li>
    </ul>
  </div>
</template>
