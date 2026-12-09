<script setup lang="ts">
import type { User } from '@/modules/feed/types'
import { UserRound } from '@lucide/vue'
import UserLink from './UserLink.vue'

interface UsernameProps {
  user: User
}

withDefaults(defineProps<UsernameProps>(), {
  user: () => ({ id: null, name: null, avatar_url: '' }),
})
</script>

<template>
  <h4 class="flex items-center text-xs font-bold text-cyber-text">
    <UserLink :user-id="user.id" class="flex items-center gap-1.5">
      <img
        v-if="user.avatar_url"
        :src="user.avatar_url"
        alt=""
        class="inline-block h-5 w-5 shrink-0 rounded-full object-cover ring-2 ring-cyber-neon-indigo"
      />
      <span
        v-else
        class="inline-block h-5 w-5 items-center justify-center rounded-full ring-2 ring-cyber-neon-indigo"
      >
        <UserRound class="h-5 w-5 text-cyber-neon-cyan" />
      </span>
      <span>{{ user.name }}</span>
    </UserLink>
  </h4>
</template>
