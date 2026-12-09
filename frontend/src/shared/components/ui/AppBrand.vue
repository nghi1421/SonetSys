<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import AppLogo from './AppLogo.vue'

const { t } = useI18n()
</script>

<template>
  <div class="flex flex-col items-center gap-3">
    <AppLogo :size="48" />
    <span class="text-lg font-bold text-cyber-text">{{ t('common.siteName') }}</span>
  </div>
</template>
