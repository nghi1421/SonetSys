<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { Inbox } from '@lucide/vue'
import AppShell from '@/shared/components/layout/AppShell.vue'
import AppButton from '@/shared/components/ui/AppButton.vue'
import PopularGroupsWidget from '@/modules/groups/components/PopularGroupsWidget.vue'
import StoriesReel from '@/modules/stories/components/StoriesReel.vue'
import NewMembersWidget from '@/modules/users/components/NewMembersWidget.vue'
import PostCard from '../components/PostCard.vue'
import FeedSkeleton from '../components/FeedSkeleton.vue'
import PostComposer from '../components/PostComposer.vue'
import PostDetailModal from '../components/PostDetailModal.vue'
import { useFeedStore } from '../store/feedStore'
import type { Post } from '../types'

type Tab = 'forYou' | 'following'
const tabs: Tab[] = ['forYou', 'following']
const activeTab = ref<Tab>('forYou')
const modalPost = ref<Post | null>(null)

const feedStore = useFeedStore()
const { t } = useI18n()

function selectTab(tab: Tab): void {
  activeTab.value = tab
  if (tab === 'following' && feedStore.followingPosts.length === 0) {
    feedStore.fetchFollowingFeed()
  }
}

onMounted(() => {
  feedStore.fetchFeed()
})
</script>

<template>
  <AppShell>
    <div class="mx-auto max-w-3xl space-y-4">
      <StoriesReel />

      <PostComposer :on-submit="feedStore.createPost" />

      <nav class="flex gap-1 border-b border-cyber-border">
        <button
          v-for="tab in tabs"
          :key="tab"
          type="button"
 class="rounded-t-hud px-4 py-2 text-xs transition-all duration-300"
          :class="
            activeTab === tab
              ? 'border-b-2 border-cyber-neon-cyan text-cyber-neon-cyan'
              : 'text-cyber-muted hover:text-cyber-text'
          "
          @click="selectTab(tab)"
        >
          {{ t(`feed.feedView.tabs.${tab}`) }}
        </button>
      </nav>

      <template v-if="activeTab === 'forYou'">
        <FeedSkeleton v-if="feedStore.loading" />

        <div v-else-if="feedStore.posts.length === 0" class="flex flex-col items-center py-16 text-center">
          <Inbox class="h-8 w-8 text-cyber-muted" />
          <p class="mt-4 text-xs font-bold text-cyber-text">{{ t('feed.feedView.emptyTitle') }}</p>
 <p class="mt-1 text-xs text-cyber-muted">
            {{ t('feed.feedView.emptyDescription') }}
          </p>
        </div>

        <template v-else>
          <PostCard
            v-for="post in feedStore.posts"
            :key="post.id"
            :post="post"
            clickable
            @open="modalPost = post"
          />

          <div v-if="feedStore.nextCursor" class="flex justify-center pt-2">
            <AppButton
              :label="t('feed.feedView.loadMore')"
              variant="secondary"
              :loading="feedStore.loadingMore"
              @click="feedStore.fetchMore"
            />
          </div>
        </template>
      </template>

      <template v-else>
        <FeedSkeleton v-if="feedStore.followingLoading" />

        <div v-else-if="feedStore.followingPosts.length === 0" class="flex flex-col items-center py-16 text-center">
          <Inbox class="h-8 w-8 text-cyber-muted" />
          <p class="mt-4 text-xs font-bold text-cyber-text">{{ t('feed.feedView.followingEmptyTitle') }}</p>
 <p class="mt-1 text-xs text-cyber-muted">
            {{ t('feed.feedView.followingEmptyDescription') }}
          </p>
        </div>

        <template v-else>
          <PostCard
            v-for="post in feedStore.followingPosts"
            :key="post.id"
            :post="post"
            clickable
            @open="modalPost = post"
          />

          <div v-if="feedStore.followingNextCursor" class="flex justify-center pt-2">
            <AppButton
              :label="t('feed.feedView.loadMore')"
              variant="secondary"
              :loading="feedStore.followingLoadingMore"
              @click="feedStore.fetchMoreFollowingFeed"
            />
          </div>
        </template>
      </template>
    </div>

    <template #right>
      <NewMembersWidget />
      <PopularGroupsWidget />
    </template>

    <PostDetailModal v-if="modalPost" :post="modalPost" @close="modalPost = null" />
  </AppShell>
</template>
