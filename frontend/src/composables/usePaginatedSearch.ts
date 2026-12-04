import { onMounted, ref, watch, type Ref } from 'vue'
import { errorMessage, type PageMeta, type Paginated, type StatusFilter } from '@/api/http'

/**
 * Lista paginada en el servidor con buscador (debounce de 300 ms) y filtro
 * de activos/inactivos.
 */
export function usePaginatedSearch<T>(
  fetchPage: (page: number, search: string, status: StatusFilter) => Promise<Paginated<T>>,
) {
  const items = ref([]) as Ref<T[]>
  const meta = ref<PageMeta | null>(null)
  const page = ref(1)
  const loading = ref(true)
  const error = ref<string | null>(null)
  const search = ref('')
  const status = ref<StatusFilter>('active')

  // Si el usuario escribe rápido, una respuesta lenta puede llegar después de
  // la más nueva; solo se usa la de la última petición.
  let lastRequest = 0

  async function load(p = page.value): Promise<void> {
    const requestId = ++lastRequest
    loading.value = true
    error.value = null
    try {
      const res = await fetchPage(p, search.value, status.value)
      if (requestId !== lastRequest) return

      // Al borrar el último registro de la última página, esa página queda vacía.
      if (res.data.length === 0 && p > 1) return load(res.meta.last_page)

      items.value = res.data
      meta.value = res.meta
      page.value = res.meta.current_page
    } catch (e) {
      if (requestId === lastRequest) error.value = errorMessage(e)
    } finally {
      if (requestId === lastRequest) loading.value = false
    }
  }

  let timer: ReturnType<typeof setTimeout> | undefined
  watch(search, () => {
    clearTimeout(timer)
    timer = setTimeout(() => load(1), 300)
  })

  watch(status, () => load(1))

  onMounted(() => load())

  return { items, meta, loading, error, search, status, load }
}
