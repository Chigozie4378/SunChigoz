<script setup lang="ts">
import { ref } from 'vue';
import type { Entry } from '../entry';

const props = defineProps<{ entry: Entry }>();
const expanded = ref(false);
</script>

<template>
  <section class="status-panel" aria-label="Foundation information">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <span class="status-badge">{{
        props.entry === 'storefront' ? 'Public entry' : 'Management entry'
      }}</span>
      <button
        type="button"
        class="details-button"
        :aria-expanded="expanded"
        aria-controls="scz-foundation-details"
        @click="expanded = !expanded"
      >
        {{ expanded ? 'Hide details' : 'View foundation details' }}
      </button>
    </div>
    <p v-show="expanded" id="scz-foundation-details" class="mt-3 text-sm">
      Vue is active. Authentication, business operations and production access are not enabled.
    </p>
  </section>
</template>
