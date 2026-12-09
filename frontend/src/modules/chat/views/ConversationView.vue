<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { ArrowLeft, MessageCircle, SendHorizontal } from '@lucide/vue'
import AppShell from '@/shared/components/layout/AppShell.vue'
import AppAlert from '@/shared/components/ui/AppAlert.vue'
import AppButton from '@/shared/components/ui/AppButton.vue'
import { useRelativeTime } from '@/shared/composables/useRelativeTime'
import { useAuthStore } from '@/modules/auth/store/authStore'
import { useChatStore } from '../store/chatStore'

const route = useRoute()
const chatStore = useChatStore()
const authStore = useAuthStore()
const { t } = useI18n()

const conversationId = computed(() => Number(route.params.conversationId))
const body = ref('')
const sending = ref(false)
const error = ref<string | null>(null)
const scrollContainer = ref<HTMLElement | null>(null)

const conversation = computed(() => chatStore.conversations.find((item) => item.id === conversationId.value) ?? null)
const messages = computed(() => chatStore.messagesByConversation[conversationId.value] ?? [])
const nextCursor = computed(() => chatStore.nextCursorByConversation[conversationId.value] ?? null)
const lastMessageId = computed(() => messages.value[messages.value.length - 1]?.id ?? null)

function initialOf(name: string): string {
  return name.trim().charAt(0).toUpperCase()
}

function isOwnMessage(senderId: number): boolean {
  return senderId === authStore.user?.id
}

const threadItems = computed(() =>
  messages.value.map((message, index) => {
    const previous = messages.value[index - 1]
    const next = messages.value[index + 1]
    return {
      message,
      isOwn: isOwnMessage(message.sender_id),
      isGroupStart: previous?.sender_id !== message.sender_id,
      isGroupEnd: next?.sender_id !== message.sender_id,
    }
  }),
)

function bubbleClass(isOwn: boolean, isGroupEnd: boolean): string {
  if (isOwn) {
    return isGroupEnd
      ? 'rounded-2xl rounded-br-md bg-cyber-neon-indigo text-white'
      : 'rounded-2xl bg-cyber-neon-indigo text-white'
  }
  return isGroupEnd
    ? 'rounded-2xl rounded-bl-md bg-cyber-bg text-cyber-text'
    : 'rounded-2xl bg-cyber-bg text-cyber-text'
}

async function scrollToBottom(): Promise<void> {
  await nextTick()
  if (scrollContainer.value) {
    scrollContainer.value.scrollTop = scrollContainer.value.scrollHeight
  }
}

async function load(): Promise<void> {
  chatStore.setActiveConversation(conversationId.value)
  if (!conversation.value) {
    await chatStore.fetchConversations()
  }
  await chatStore.fetchMessages(conversationId.value)
  await scrollToBottom()
}

async function handleSend(): Promise<void> {
  const trimmed = body.value.trim()
  if (!trimmed || sending.value) return

  sending.value = true
  error.value = null
  try {
    await chatStore.sendMessage(conversationId.value, trimmed)
    body.value = ''
  } catch {
    error.value = t('chat.conversationView.sendError')
  } finally {
    sending.value = false
  }
}

function loadOlder(): void {
  chatStore.fetchMoreMessages(conversationId.value)
}

onMounted(load)
watch(conversationId, load)
// Only auto-scroll when a message is appended at the end (new send/push),
// never when older messages are prepended by the "load older" button.
watch(lastMessageId, (current, previous) => {
  if (current !== null && current !== previous) {
    scrollToBottom()
  }
})

onBeforeUnmount(() => {
  chatStore.setActiveConversation(null)
})
</script>

<template>
  <AppShell>
    <section
      class="mx-auto flex h-[calc(100vh-7rem)] max-w-3xl flex-col overflow-hidden rounded-hud border border-cyber-border bg-cyber-surface shadow-sm"
    >
      <header class="flex items-center gap-3 border-b border-cyber-border px-4 py-3">
        <router-link
          :to="{ name: 'messages' }"
          class="rounded-full p-2 text-cyber-muted transition-all duration-300 hover:bg-cyber-bg hover:text-cyber-neon-indigo focus:outline-none focus:ring-2 focus:ring-cyber-neon-indigo/60 focus:ring-offset-2 focus:ring-offset-cyber-surface"
          :aria-label="t('chat.conversationView.back')"
        >
          <ArrowLeft class="h-4 w-4" />
        </router-link>
        <template v-if="conversation">
          <img
            v-if="conversation.other_participant.avatar_url"
            :src="conversation.other_participant.avatar_url"
            :alt="conversation.other_participant.name"
            class="h-10 w-10 rounded-full object-cover"
          />
          <span
            v-else
            class="flex h-10 w-10 items-center justify-center rounded-full border border-cyber-border bg-cyber-surface text-sm font-bold text-cyber-text"
          >
            {{ initialOf(conversation.other_participant.name) }}
          </span>
          <p class="truncate text-sm font-bold text-cyber-text">{{ conversation.other_participant.name }}</p>
        </template>
        <div v-else class="flex animate-pulse items-center gap-3">
          <div class="h-10 w-10 rounded-full bg-cyber-border" />
          <div class="h-3 w-32 rounded-full bg-cyber-border" />
        </div>
      </header>

      <div ref="scrollContainer" class="flex-1 overflow-y-auto px-4 py-4">
        <div v-if="chatStore.messagesLoading" class="space-y-3">
          <div
            v-for="i in 4"
            :key="i"
            class="h-9 animate-pulse rounded-2xl bg-cyber-bg"
            :class="i % 2 === 0 ? 'ml-auto w-1/2' : 'mr-auto w-2/3'"
          />
        </div>

        <template v-else>
          <div v-if="nextCursor" class="flex justify-center pb-4">
            <AppButton
              :label="t('chat.conversationView.loadOlder')"
              variant="secondary"
              :loading="chatStore.messagesLoadingMore"
              @click="loadOlder"
            />
          </div>

          <div v-if="messages.length === 0" class="flex h-full flex-col items-center justify-center text-center">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-cyber-neon-indigo/10">
              <MessageCircle class="h-6 w-6 text-cyber-neon-indigo" />
            </span>
            <p class="mt-4 text-sm font-bold text-cyber-text">{{ t('chat.conversationView.emptyTitle') }}</p>
            <p class="mt-1 text-xs text-cyber-muted">{{ t('chat.conversationView.emptyDescription') }}</p>
          </div>

          <div
            v-for="item in threadItems"
            :key="item.message.id"
            :class="item.isGroupStart ? 'mt-4 first:mt-0' : 'mt-1'"
          >
            <div class="flex items-end gap-2" :class="item.isOwn ? 'justify-end' : 'justify-start'">
              <template v-if="!item.isOwn && conversation">
                <template v-if="item.isGroupEnd">
                  <img
                    v-if="conversation.other_participant.avatar_url"
                    :src="conversation.other_participant.avatar_url"
                    :alt="conversation.other_participant.name"
                    class="h-7 w-7 shrink-0 rounded-full object-cover"
                  />
                  <span
                    v-else
                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-cyber-border bg-cyber-surface text-xs font-bold text-cyber-text"
                  >
                    {{ initialOf(conversation.other_participant.name) }}
                  </span>
                </template>
                <span v-else class="w-7 shrink-0" />
              </template>

              <p
                class="max-w-[75%] whitespace-pre-wrap break-words px-4 py-2 text-sm"
                :class="bubbleClass(item.isOwn, item.isGroupEnd)"
              >
                {{ item.message.body }}
              </p>
            </div>
            <p
              v-if="item.isGroupEnd"
              class="mt-1 px-1 text-xs text-cyber-muted"
              :class="item.isOwn ? 'text-right' : 'pl-10'"
            >
              {{ useRelativeTime(item.message.created_at) }}
            </p>
          </div>
        </template>
      </div>

      <AppAlert v-if="error" class="mx-4 mb-2">{{ error }}</AppAlert>

      <form class="flex items-end gap-2 border-t border-cyber-border px-4 py-3" @submit.prevent="handleSend">
        <textarea
          v-model="body"
          rows="1"
          :placeholder="t('chat.conversationView.placeholder')"
          class="block max-h-32 min-h-10 w-full resize-none rounded-3xl border border-transparent bg-cyber-bg px-4 py-2 text-sm text-cyber-text transition-all duration-300 placeholder:text-cyber-muted focus:border-cyber-neon-indigo/40 focus:outline-none focus:ring-2 focus:ring-cyber-neon-indigo/30"
          @keydown.enter.exact.prevent="handleSend"
        />
        <button
          type="submit"
          class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-cyber-neon-indigo text-white transition-all duration-300 hover:shadow-cyan-glow focus:outline-none focus:ring-2 focus:ring-cyber-neon-indigo/60 focus:ring-offset-2 focus:ring-offset-cyber-surface disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:shadow-none"
          :disabled="!body.trim() || sending"
          :aria-label="t('chat.conversationView.send')"
        >
          <span v-if="sending" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white" />
          <SendHorizontal v-else class="h-4 w-4" />
        </button>
      </form>
    </section>
  </AppShell>
</template>
