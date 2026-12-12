<script setup>
import { computed, ref } from 'vue';

/**
 * Where files come in: the select button, the hidden file input, the hint with
 * the types and the limit, and the drop handling.
 *
 * It says nothing about what happens to the files. Every selection or drop
 * leaves it as one `add-files` event with a list of descriptors, and the parent
 * decides whether they are welcome - so adding works while uploads run, and a
 * dropped folder is handed over with the reason it cannot be taken instead of
 * being dropped on the floor in silence.
 *
 * The zone itself is not focusable and has no role: the button is the control.
 * The input stays in the page, out of the tab order and hidden from assistive
 * technology, because Playwright's `setInputFiles` needs an element to talk to
 * and `display: none` would take it away.
 */
const props = defineProps({
    // the extensions and MIME types of the file dialog
    accept: { type: String, default: '' },
    // already filled by the parent: "JPG, GIF ... · up to 28 MB per file"
    hint: { type: String, default: '' },
    i18n: { type: Object, required: true },
});

const emit = defineEmits(['add-files']);

const input = ref(null);
const selectButton = ref(null);

/**
 * How deep the drag is inside the zone. `dragenter` and `dragleave` fire for
 * every child the pointer crosses, so a plain flag would flicker off each time
 * the files pass over the button. The counter goes up on every enter and down
 * on every leave, and the zone is "dragging" while it is above zero.
 */
const depth = ref(0);

const dragging = computed(() => depth.value > 0);

const dropHint = computed(() => (dragging.value
    ? props.i18n.COM_EVENTGALLERY_EVENT_UPLOAD_DROP_ACTIVE
    : props.i18n.COM_EVENTGALLERY_EVENT_UPLOAD_DROP_HINT));

function openDialog() {
    input.value.click();
}

/** the parent gets the same shape whether the file was picked or dropped */
function describe(file) {
    return { name: file.name, file, type: file.type, source: 'local' };
}

function onChange(event) {
    const files = Array.from(event.target.files);

    // the same file has to be selectable again: the input only fires `change`
    // when its value differs from the last one
    event.target.value = '';

    if (files.length === 0) {
        return;
    }
    emit('add-files', files.map(describe));
}

/**
 * Text, links and images can be dragged across the page too. The zone answers
 * only to files - a dragged link must keep its default, which is to open it.
 */
function bringsFiles(event) {
    const types = event.dataTransfer ? event.dataTransfer.types : null;

    return types !== null && Array.from(types).includes('Files');
}

/**
 * A dropped folder is not a file. The browser tells so through the entry API
 * where it has one; where it has none, a "file" of zero bytes with no type is
 * the only trace a folder leaves.
 */
function isFolder(file, item) {
    const entry = item && typeof item.webkitGetAsEntry === 'function' ? item.webkitGetAsEntry() : null;

    if (entry) {
        return entry.isDirectory === true;
    }
    return file.size === 0 && file.type === '';
}

function onDragEnter(event) {
    if (!bringsFiles(event)) {
        return;
    }
    event.preventDefault();
    depth.value += 1;
}

function onDragOver(event) {
    if (!bringsFiles(event)) {
        return;
    }
    // without this the browser refuses the drop and `drop` never fires
    event.preventDefault();
    event.dataTransfer.dropEffect = 'copy';
}

function onDragLeave(event) {
    if (!bringsFiles(event)) {
        return;
    }
    depth.value = Math.max(0, depth.value - 1);
}

function onDrop(event) {
    if (!bringsFiles(event)) {
        return;
    }
    event.preventDefault();
    depth.value = 0;

    const items = event.dataTransfer.items;
    const descriptors = Array.from(event.dataTransfer.files).map((file, index) => (
        isFolder(file, items ? items[index] : null)
            ? { name: file.name, reject: 'reject-folder' }
            : describe(file)
    ));

    if (descriptors.length === 0) {
        return;
    }
    emit('add-files', descriptors);
}

/** the parent puts the focus here when the list it was in has gone */
function focusSelect() {
    selectButton.value.focus();
}

defineExpose({ focusSelect });
</script>

<template>
  <div
    class="eg-upload__dropzone"
    data-eg-upload-dropzone
    :data-eg-upload-dragging="dragging ? '' : undefined"
    @dragenter="onDragEnter"
    @dragover="onDragOver"
    @dragleave="onDragLeave"
    @drop="onDrop"
  >
    <button
      ref="selectButton"
      type="button"
      class="btn btn-primary"
      aria-describedby="eg-upload-hint"
      data-eg-upload-select
      @click="openDialog"
    >
      {{ i18n.COM_EVENTGALLERY_EVENT_UPLOAD_SELECT_BUTTON }}
    </button>
    <span class="eg-upload__drop-hint">{{ dropHint }}</span>
    <span id="eg-upload-hint" class="eg-upload__hint small" data-eg-upload-hint>{{ hint }}</span>
    <input
      ref="input"
      type="file"
      multiple
      :accept="accept"
      class="eg-upload__sr-only"
      tabindex="-1"
      aria-hidden="true"
      data-eg-upload-input
      @change="onChange"
    />
  </div>
</template>
