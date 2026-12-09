<script setup lang="ts">
interface UserLinkProps {
  userId: number | null | undefined
}

defineProps<UserLinkProps>()
</script>

<template>
  <RouterLink
    v-if="userId"
    :to="{ name: 'user-profile', params: { id: userId } }"
    class="rounded-hud transition-colors duration-300 hover:text-cyber-neon-indigo hover:underline focus:outline-none focus:ring-2 focus:ring-cyber-neon-indigo/60 focus:ring-offset-2 focus:ring-offset-cyber-bg"
  >
    <slot />
  </RouterLink>
  <span v-else>
    <slot />
  </span>
</template>
