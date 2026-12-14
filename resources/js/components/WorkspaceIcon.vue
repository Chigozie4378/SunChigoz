<script setup lang="ts">
defineProps<{ name: string }>();
</script>

<template>
  <svg
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.6"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
    class="scz-icon"
  >
    <path v-if="name === 'overview'" d="M3 3h7v7H3zm11 0h7v7h-7zM3 14h7v7H3zm11 0h7v7h-7z" />
    <path
      v-else-if="name === 'staff'"
      d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m16 0v-2a4 4 0 0 0-3-4M14 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0zm3-3a4 4 0 0 1 0 8"
    />
    <path
      v-else-if="name === 'access' || name === 'account'"
      d="m12 22-5-3a9 9 0 0 1-4-8V5l9-3 9 3v6a9 9 0 0 1-4 8zm-4-10 3 3 5-6"
    />
    <path
      v-else-if="name === 'branches'"
      d="M3 21h18M6 21V3h12v18M9 7h1m4 0h1M9 11h1m4 0h1M9 15h1m4 0h1M10 21v-3h4v3"
    />
    <path v-else-if="name === 'catalogue'" d="m12 3 9 5v8l-9 5-9-5V8zm0 9 9-4m-9 4L3 8m9 4v9" />
    <path v-else-if="name === 'purchases'" d="M4 3h16v18l-4-2-4 2-4-2-4 2zM8 8h8m-8 4h8m-8 4h4" />
    <path v-else-if="name === 'pricing'" d="M4 19V5m0 14h16M8 15l4-5 3 3 5-7" />
    <path v-else-if="name === 'bell'" d="M5 18h14l-2-3V9a5 5 0 0 0-10 0v6zM10 21h4" />
    <path v-else-if="name === 'gallery'" d="M3 4h18v16H3zm0 13 6-6 4 4 3-3 5 5M16 8h.01" />
    <path v-else-if="name === 'devices'" d="M3 4h18v13H3zm9 13v4m-4 0h8" />
    <path v-else-if="name === 'sessions'" d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 5v5l4 2" />
    <path v-else-if="name === 'search'" d="M16 16l5 5M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0z" />
    <path v-else-if="name === 'menu'" d="M3 5h18M3 12h18M3 19h18" />
    <path v-else-if="name === 'logout'" d="M10 3H4v18h6m5-14 5 5-5 5m5-5H9" />
    <path
      v-else-if="name === 'sun'"
      d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zm0-6v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2"
    />
    <path v-else d="m9 18 6-6-6-6" />
  </svg>
</template>
