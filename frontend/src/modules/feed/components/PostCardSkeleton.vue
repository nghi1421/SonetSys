<script setup lang="ts">
interface PostCardSkeletonProps {
  withMedia?: boolean
}

withDefaults(defineProps<PostCardSkeletonProps>(), {
  withMedia: false,
})
</script>

<template>
  <div class="rounded-hud border border-cyber-border bg-cyber-surface p-5" aria-hidden="true">
    <div class="flex items-center gap-3">
      <span class="skeleton h-10 w-10 shrink-0 rounded-full" />
      <div class="flex-1 space-y-2">
        <span class="skeleton block h-3 w-32 rounded-full" />
        <span class="skeleton block h-2.5 w-20 rounded-full" />
      </div>
    </div>

    <div class="mt-4 space-y-2">
      <span class="skeleton block h-2.5 w-full rounded-full" />
      <span class="skeleton block h-2.5 w-11/12 rounded-full" />
      <span class="skeleton block h-2.5 w-2/3 rounded-full" />
    </div>

    <span v-if="withMedia" class="skeleton mt-4 block aspect-video w-full rounded-hud" />

    <div class="mt-4 flex items-center gap-2 border-t border-cyber-border pt-4">
      <span class="skeleton h-7 w-16 rounded-full" />
      <span class="skeleton h-7 w-12 rounded-full" />
      <span class="skeleton h-7 w-12 rounded-full" />
    </div>
  </div>
</template>
