<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import type { AdminTableView } from '../workspace';

const props = defineProps<{
  label: string;
  applyView: (view: AdminTableView) => { count: number; pages: number; page: number };
}>();
const query = ref('');
const sort = ref<AdminTableView['sort']>('original');
const size = ref(10);
const page = ref(1);
const result = ref({ count: 0, pages: 1, page: 1 });
const range = computed(() => {
  if (result.value.count === 0) return 'No matching rows';
  const first = (result.value.page - 1) * size.value + 1;
  const last = Math.min(result.value.page * size.value, result.value.count);
  return `${first}–${last} of ${result.value.count} matching rows`;
});
watch([query, sort, size], () => {
  page.value = 1;
});
watch(
  [query, sort, size, page],
  () => {
    result.value = props.applyView({
      query: query.value,
      sort: sort.value,
      size: size.value,
      page: page.value,
    });
  },
  { immediate: true },
);
</script>

<template>
  <div class="scz-admin-filter scz-admin-controls">
    <label>{{ label }} <input v-model="query" type="search" :placeholder="label" /></label>
    <label>
      Sort by
      <select v-model="sort">
        <option value="original">Original order</option>
        <option value="name-asc">Name A–Z</option>
        <option value="name-desc">Name Z–A</option>
      </select>
    </label>
    <label>
      Rows per page
      <select v-model.number="size">
        <option :value="10">10</option>
        <option :value="25">25</option>
        <option :value="50">50</option>
      </select>
    </label>
    <div class="scz-admin-pagination">
      <span role="status">{{ range }}</span>
      <button type="button" :disabled="result.page <= 1" @click="page = result.page - 1">Previous</button>
      <span>Page {{ result.page }} of {{ result.pages }}</span>
      <button type="button" :disabled="result.page >= result.pages" @click="page = result.page + 1">
        Next
      </button>
    </div>
  </div>
</template>
