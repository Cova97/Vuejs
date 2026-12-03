import { onMounted, ref, watch, type Ref } from 'vue'
import type { PageMeta, Paginated } from '@/api/http'

/**
 * Lista paginada en el servidor con buscador (debounce de 300 ms).
 */
export function usePaginatedSearch<T>(
  fetchPage: (page: number, search: string) => Promise<Paginated<T>>,
) {
  const items = ref([]) as Ref<T[]>
  const meta = ref<PageMeta | null>(null)
  const page = ref(1)
  const loading = ref(true)
  const error = ref<string | null>(null)
  const search = ref('')

  async function load(p = page.value): Promise<void> {
    loading.value = true
    error.value = null
    try {
      const res = await fetchPage(p, search.value)

      // Al borrar el último registro de la última página, esa página queda vacía.
      if (res.data.length === 0 && p > 1) return load(res.meta.last_page)

      items.value = res.data
      meta.value = res.meta
      page.value = res.meta.current_page
    } catch (e) {
      error.value = String(e)
    } finally {
      loading.value = false
    }
  }

  let timer: ReturnType<typeof setTimeout> | undefined
  watch(search, () => {
    clearTimeout(timer)
    timer = setTimeout(() => load(1), 300)
  })

  onMounted(() => load())

  return { items, meta, loading, error, search, load }
}
