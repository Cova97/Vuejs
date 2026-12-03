import { ref } from 'vue'
import { alertsApi } from '@/api/alerts'
import type { AlertSummary } from '@/types/alert'

// "Store" del resumen de alertas, igual que stores/auth.ts:
// la variable se crea UNA vez aquí afuera, así el menú (App.vue) y la pantalla
// de Alertas ven el mismo número. Cuando alguien llama refresh(), los dos se actualizan.

const summary = ref<AlertSummary>({ total: 0, companies: [] })

async function refresh() {
  try {
    summary.value = await alertsApi.summary()
  } catch {
    // Si falla (por ejemplo, sin sesión), dejamos el último valor. No es grave:
    // es solo el contador del menú.
  }
}

export function useAlerts() {
  return { summary, refresh }
}
