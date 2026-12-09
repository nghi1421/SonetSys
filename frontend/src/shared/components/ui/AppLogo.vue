<script setup lang="ts">
interface LogoProps {
  size?: number
}

withDefaults(defineProps<LogoProps>(), {
  size: 28,
})
</script>

<template>
  <svg
    :width="size"
    :height="size"
    viewBox="0 0 64 64"
    xmlns="http://www.w3.org/2000/svg"
    aria-hidden="true"
    class="shrink-0"
  >
    <rect width="64" height="64" rx="16" class="fill-cyber-neon-indigo" />
    <path
      d="M38.5 20.2C36.4 18.8 33.8 18 31 18c-5.3 0-9 3-9 7.3 0 4.2 3.5 6 9.3 7.3 5.8 1.3 9.3 3.3 9.3 7.6 0 4.6-4.1 7.8-9.6 7.8-2.9 0-5.6-.8-7.7-2.2"
      fill="none"
      stroke="#fff"
      stroke-width="5.5"
      stroke-linecap="round"
    />
    <circle cx="45" cy="18.5" r="4.5" fill="#fff" />
    <circle cx="19" cy="45.5" r="4.5" fill="#fff" />
  </svg>
</template>
