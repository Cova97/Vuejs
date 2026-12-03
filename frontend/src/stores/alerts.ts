import { ref } from 'vue'
import { alertsApi } from '@/api/alerts'
import type { AlertSummary } from '@/types/alert'

// Estado a nivel de módulo: el menú y la pantalla de Alertas comparten el mismo resumen.
const summary = ref<AlertSummary>({ total: 0, companies: [] })

async function refresh() {
  try {
    summary.value = await alertsApi.summary()
  } catch {
    // Es solo el contador del menú: si falla se queda el último valor.
  }
}

export function useAlerts() {
  return { summary, refresh }
}
