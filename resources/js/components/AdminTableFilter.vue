<script setup lang="ts">
import { ref } from 'vue';
const props = defineProps<{ label: string; count: number; applyFilter: (query: string) => number }>();
const query = ref('');
const count = ref(props.count);
function update(event: Event) {
  if (!(event.target instanceof HTMLInputElement)) return;
  query.value = event.target.value;
  count.value = props.applyFilter(query.value);
}
</script>
<template>
  <div class="scz-admin-filter">
    <label>{{ label }} <input :value="query" type="search" @input="update" :placeholder="label" /></label>
    <span role="status">{{ count }} matching rows</span>
  </div>
</template>
