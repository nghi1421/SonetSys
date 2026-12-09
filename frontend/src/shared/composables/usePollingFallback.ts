import { onBeforeUnmount, onMounted } from 'vue'
import { isRealtimeConnected } from '@/shared/echo'

export function usePollingFallback(task: () => Promise<void>, intervalMs: number): void {
  let timer: ReturnType<typeof setInterval> | null = null

  function tick(): void {
    if (document.visibilityState !== 'visible') return

    task().catch((error: unknown) => {
      console.warn('Polling fallback request failed:', error)
    })
  }

  onMounted(() => {
    if (isRealtimeConnected()) return

    timer = setInterval(tick, intervalMs)
  })

  onBeforeUnmount(() => {
    if (timer !== null) clearInterval(timer)
  })
}
