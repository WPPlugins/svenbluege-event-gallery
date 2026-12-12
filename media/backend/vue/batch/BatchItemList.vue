<script setup>
import { computed, ref } from 'vue';
import { sprintf } from '../../js/Sprintf.js';
import BatchItem from './BatchItem.vue';

/**
 * The items of a batch run, with a bar to search, narrow and order them.
 *
 * The sync and the thumbnail screen have one flat list of events; the cache
 * screen sorts its entries into groups (thumbnails, Google Photos, Flickr, ...).
 * One list serves both: without `groups` everything lands in a single unnamed
 * group.
 *
 * A site with a few hundred events has a few hundred rows here, so the list is
 * not usable without the bar. What can be searched, narrowed and ordered is up
 * to the screen: it knows what its items mean, the list only knows how to apply
 * it.
 *
 * Narrowing never changes the selection - a run works on what is ticked, whether
 * it is on screen or not - but "select all" only takes what is on screen, which
 * is what one expects from a filtered list.
 */
const props = defineProps({
    items: { type: Array, default: () => [] },
    // [{ name, label }] in the order they should appear
    groups: { type: Array, default: () => [] },
    blocked: { type: Boolean, default: false },
    // the list is not empty, it is not known yet - saying "nothing to do" while the
    // server is still listing an S3 bucket answers the user's question wrongly
    loading: { type: Boolean, default: false },
    // [{ key, label, compare(a, b) }] - the first one is the default order
    sorts: { type: Array, default: () => [] },
    // [{ key, label, test(item) }] - one of them at a time, plus "all"
    filters: { type: Array, default: () => [] },
    i18n: { type: Object, required: true },
});

const emit = defineEmits(['update:item', 'check-all', 'check-none']);

const search = ref('');
const sortKey = ref('');
const filterKey = ref('');

const hasBar = computed(() => props.sorts.length > 0 || props.filters.length > 0);

/**
 * The order in effect: the one which was picked, or the screen's first, which is
 * what it means by "the default". Reading it this way rather than remembering the
 * default in the ref keeps the list right when a screen builds its orders from
 * something it is still loading.
 */
const sort = computed(() => props.sorts.find((one) => one.key === sortKey.value) || props.sorts[0] || null);
const filter = computed(() => props.filters.find((one) => one.key === filterKey.value) || null);

/** the items the bar leaves over, in the chosen order */
const visible = computed(() => {
    const needle = search.value.trim().toLowerCase();

    let list = props.items;

    if (needle !== '') {
        // an event is searched by the name it is called, but just as often by the
        // folder it lives in - the second line is part of what the row says
        list = list.filter((item) => (String(item.label) + ' ' + String(item.subtitle || ''))
            .toLowerCase().includes(needle));
    }

    if (filter.value) {
        list = list.filter(filter.value.test);
    }

    if (sort.value) {
        list = list.slice().sort(sort.value.compare);
    }

    return list;
});

const sections = computed(() => {
    if (props.groups.length === 0) {
        return [{ name: null, label: null, items: visible.value }];
    }

    return props.groups
        .map((group) => ({
            name: group.name,
            label: group.label,
            items: visible.value.filter((item) => item.group === group.name),
        }))
        .filter((section) => section.items.length > 0);
});

const isEmpty = computed(() => props.items.length === 0);
const nothingMatches = computed(() => !isEmpty.value && visible.value.length === 0);
const isNarrowed = computed(() => visible.value.length !== props.items.length);

const anyChecked = computed(() => visible.value.some((item) => item.checked));
const allChecked = computed(() => visible.value.length > 0 && visible.value.every((item) => item.checked));

function setChecked(item, checked) {
    emit('update:item', { ...item, checked });
}

/**
 * Ticking everything means everything which is on screen.
 *
 * The run itself works on what is ticked, filtered away or not - unticking by
 * narrowing would lose a selection the moment someone searches for something
 * else - so the screen is told which rows the two buttons meant.
 */
function checkVisible(checked) {
    emit(checked ? 'check-all' : 'check-none', visible.value.map((item) => item.id));
}
</script>

<template>
  <div class="eg-batch__items" :aria-busy="blocked ? 'true' : 'false'">
    <p v-if="isEmpty && !loading" class="text-muted" data-eg-batch-empty>
      {{ i18n.COM_EVENTGALLERY_BATCHRUN_NOTHING_TO_DO }}
    </p>

    <div v-if="!isEmpty && !loading" class="eg-batch__bar">
      <!-- two buttons side by side in the gap of the bar, not a Bootstrap `btn-group` -->
      <button
        type="button"
        class="btn btn-sm btn-outline-secondary"
        data-eg-batch-check-all
        :disabled="blocked || allChecked"
        @click="checkVisible(true)"
      >
        {{ i18n.COM_EVENTGALLERY_BATCHRUN_CHECK_ALL }}
      </button>
      <button
        type="button"
        class="btn btn-sm btn-outline-secondary"
        data-eg-batch-check-none
        :disabled="blocked || !anyChecked"
        @click="checkVisible(false)"
      >
        {{ i18n.COM_EVENTGALLERY_BATCHRUN_CHECK_NONE }}
      </button>

      <template v-if="hasBar">
        <label class="visually-hidden" for="eg-batch-search">
          {{ i18n.COM_EVENTGALLERY_BATCHRUN_SEARCH }}
        </label>
        <input
          id="eg-batch-search"
          v-model="search"
          type="search"
          class="form-control form-control-sm eg-batch__search"
          :placeholder="i18n.COM_EVENTGALLERY_BATCHRUN_SEARCH"
          data-eg-batch-search
        />

        <label v-if="filters.length" class="visually-hidden" for="eg-batch-filter">
          {{ i18n.COM_EVENTGALLERY_BATCHRUN_FILTER }}
        </label>
        <select
          v-if="filters.length"
          id="eg-batch-filter"
          v-model="filterKey"
          class="form-select form-select-sm eg-batch__select"
          data-eg-batch-filter
        >
          <option value="">{{ i18n.COM_EVENTGALLERY_BATCHRUN_FILTER_ALL }}</option>
          <option v-for="filter in filters" :key="filter.key" :value="filter.key">{{ filter.label }}</option>
        </select>

        <label v-if="sorts.length" class="visually-hidden" for="eg-batch-sort">
          {{ i18n.COM_EVENTGALLERY_BATCHRUN_SORT }}
        </label>
        <select
          v-if="sorts.length"
          id="eg-batch-sort"
          :value="sort ? sort.key : ''"
          class="form-select form-select-sm eg-batch__select"
          data-eg-batch-sort
          @change="sortKey = $event.target.value"
        >
          <option v-for="sort in sorts" :key="sort.key" :value="sort.key">{{ sort.label }}</option>
        </select>

        <span v-if="isNarrowed" class="small text-muted" data-eg-batch-count>
          {{ sprintf(i18n.COM_EVENTGALLERY_BATCHRUN_SHOWING, visible.length, items.length) }}
        </span>
      </template>
    </div>

    <p v-if="nothingMatches && !loading" class="text-muted" data-eg-batch-nomatch>
      {{ i18n.COM_EVENTGALLERY_BATCHRUN_NO_MATCH }}
    </p>

    <template v-for="section in sections" :key="section.name || '_'">
      <!-- the second level: the title of the page is the first, and nothing stands between -->
      <h2 v-if="section.label" class="h5 mt-3">{{ section.label }}</h2>
      <ul class="list-group list-group-flush eg-batch__list">
        <BatchItem
          v-for="item in section.items"
          :key="item.id"
          :item="item"
          :blocked="blocked"
          :i18n="i18n"
          @update:checked="setChecked(item, $event)"
        />
      </ul>
    </template>
  </div>
</template>
