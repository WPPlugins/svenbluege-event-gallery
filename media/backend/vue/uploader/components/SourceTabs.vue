<script setup>
import { computed, ref } from 'vue';

/**
 * The tabs which pick where the files come from: this device or Google Photos.
 *
 * It is a tablist of its own rather than Bootstrap's, because the site client
 * loads no Bootstrap JS and the administrator's `bootstrap.tab` would activate
 * a tab the moment it is focused. Activation here is manual: the arrow keys,
 * Home and End only move the focus, and a tab is selected by Enter, Space or a
 * click. Mounting the Google panel starts requests, so walking past it with
 * the arrow keys must not mount it.
 *
 * The tabindex roves: only the selected tab is in the tab order, the others are
 * reached with the arrow keys, which is what a screen reader user expects of a
 * `tablist`. The panel the tabs control belongs to the parent, so the
 * `aria-controls` id is fixed here and the parent renders the element with it.
 */
const props = defineProps({
    // [{ id, label }] in the order they appear
    tabs: { type: Array, default: () => [] },
    // the id of the selected tab
    modelValue: { type: String, default: '' },
    // what the tablist is about, as its aria-label
    label: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);

const root = ref(null);

/**
 * The tab which is in the tab order. That is the selected one; when nothing is
 * selected yet it is the first, because a tablist with no reachable tab would
 * lock a keyboard user out of every source.
 *
 * Only a rendered tab reads this, so there is a first tab whenever it runs.
 */
const reachableId = computed(() => {
    if (props.tabs.some((tab) => tab.id === props.modelValue)) {
        return props.modelValue;
    }
    return props.tabs[0].id;
});

function isSelected(tab) {
    return tab.id === props.modelValue;
}

function select(tab) {
    emit('update:modelValue', tab.id);
}

/**
 * The `dir` of the page, not of the component: an administrator working in
 * Arabic or Hebrew has `dir="rtl"` on `<html>`, and "the next tab" then sits
 * to the left.
 */
function isRightToLeft() {
    return String(document.documentElement.getAttribute('dir') || '').toLowerCase() === 'rtl';
}

function focusTab(index) {
    const buttons = root.value.querySelectorAll('[role="tab"]');
    buttons[index].focus();
}

function onKeydown(event, index) {
    const count = props.tabs.length;
    const forward = isRightToLeft() ? 'ArrowLeft' : 'ArrowRight';
    const backward = isRightToLeft() ? 'ArrowRight' : 'ArrowLeft';
    let target;

    switch (event.key) {
        case forward:
            target = (index + 1) % count;
            break;
        case backward:
            target = (index - 1 + count) % count;
            break;
        case 'Home':
            target = 0;
            break;
        case 'End':
            target = count - 1;
            break;
        case 'Enter':
        case ' ':
            // stop the button's own click, which would select a second time
            event.preventDefault();
            select(props.tabs[index]);
            return;
        default:
            return;
    }

    // the arrow keys must not scroll the page while they walk the tabs
    event.preventDefault();
    focusTab(target);
}
</script>

<template>
  <div ref="root" class="nav nav-tabs eg-upload__tabs" role="tablist" :aria-label="label">
    <button
      v-for="(tab, index) in tabs"
      :id="'eg-upload-tab-' + tab.id"
      :key="tab.id"
      type="button"
      class="nav-link"
      :class="{ active: isSelected(tab) }"
      role="tab"
      :aria-selected="isSelected(tab) ? 'true' : 'false'"
      aria-controls="eg-upload-tabpanel"
      :tabindex="tab.id === reachableId ? 0 : -1"
      :data-eg-upload-tab="tab.id"
      @click="select(tab)"
      @keydown="onKeydown($event, index)"
    >
      <!-- the selected tab is told apart by the icon and the word, not by colour alone -->
      <span v-if="isSelected(tab)" class="icon-check" aria-hidden="true" />
      {{ tab.label }}
    </button>
  </div>
</template>
