<script setup lang="ts">
import { ref, watch } from 'vue';
import { readPreference, savePreference, themes, type Theme } from '../workspace';

const theme = ref<Theme>(
  themes.find((item) => item.id === readPreference('storefront-theme'))?.id ?? 'green-white',
);
watch(
  theme,
  (value) => {
    const root = document.querySelector<HTMLElement>('#scz-storefront');
    if (root) root.dataset.theme = value;
    savePreference('storefront-theme', value);
  },
  { immediate: true },
);
</script>

<template>
  <label class="scz-shop-theme">
    Appearance
    <select v-model="theme">
      <option v-for="item in themes" :key="item.id" :value="item.id">{{ item.label }}</option>
    </select>
  </label>
</template>
