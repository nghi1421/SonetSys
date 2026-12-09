<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import PostCardSkeleton from './PostCardSkeleton.vue'

const { t } = useI18n()
</script>

<template>
  <div class="space-y-4" role="status" aria-live="polite">
    <span class="sr-only">{{ t('common.loading') }}</span>
    <PostCardSkeleton />
    <PostCardSkeleton with-media />
    <PostCardSkeleton />
  </div>
</template>
