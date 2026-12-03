<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { movementsApi } from '@/api/movements'
import type { PageMeta } from '@/api/http'
import type { MovementType, StockMovement } from '@/types/movement'
import PaginationBar from './PaginationBar.vue'

// Este componente sirve para los dos historiales:
//  - <MovementHistory :company-id="5" />  -> movimientos de una empresa
//  - <MovementHistory :part-id="3" />     -> movimientos de una pieza
// "reloadKey" es un número que el padre sube cuando hay un movimiento nuevo,
// para que aquí volvamos a pedir la primera página.
const props = defineProps<{
  companyId?: number
  partId?: number
  reloadKey?: number
}>()

const movements = ref<StockMovement[]>([])
const meta = ref<PageMeta | null>(null)
const loading = ref(true)
const error = ref<string | null>(null)

// En el historial de una empresa mostramos la pieza; en el de una pieza, la empresa.
const byCompany = computed(() => props.companyId !== undefined)

async function load(page = 1) {
  loading.value = true
  error.value = null
  try {
    const res = byCompany.value
      ? await movementsApi.forCompany(props.companyId!, page)
      : await movementsApi.forPart(props.partId!, page)
    movements.value = res.data
    meta.value = res.meta
  } catch (e) {
    error.value = String(e)
  } finally {
    loading.value = false
  }
}

// immediate: true = también se ejecuta al montar el componente (primera carga).
watch(() => [props.companyId, props.partId, props.reloadKey], () => load(1), { immediate: true })

const labels: Record<MovementType, string> = {
  entrada: 'Entrada',
  salida: 'Salida',
  ajuste: 'Ajuste',
}
const badgeClass: Record<MovementType, string> = {
  entrada: 'badge-success',
  salida: 'badge-danger',
  ajuste: 'badge-muted',
}

// +5 / -3 (los positivos llevan el signo + para que se lea mejor).
const signed = (n: number) => (n > 0 ? `+${n}` : String(n))

// Intl.DateTimeFormat da formato de fecha en español: "3 dic 2026, 14:05".
const dateFmt = new Intl.DateTimeFormat('es-MX', { dateStyle: 'medium', timeStyle: 'short' })
const formatDate = (iso: string) => dateFmt.format(new Date(iso))
</script>

<template>
  <section class="card">
    <div class="card-header">
      <h2>
        Historial de movimientos
        <span v-if="meta" class="badge badge-muted">{{ meta.total }}</span>
      </h2>
    </div>

    <div v-if="error" class="alert alert-danger">Error: {{ error }}</div>

    <p v-else-if="loading && !meta" class="muted">Cargando...</p>

    <div v-else-if="movements.length === 0" class="empty-state">
      Todavía no hay movimientos.
    </div>

    <template v-else>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Fecha</th>
              <th>Tipo</th>
              <th>{{ byCompany ? 'Pieza' : 'Empresa' }}</th>
              <th class="num">Cambio</th>
              <th class="num">Quedó</th>
              <th>Usuario</th>
              <th>Nota</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="m in movements" :key="m.id">
              <td class="nowrap">{{ formatDate(m.created_at) }}</td>
              <td>
                <span class="badge" :class="badgeClass[m.type]">{{ labels[m.type] }}</span>
              </td>
              <td v-if="byCompany">
                <span class="mono">{{ m.part?.sku }}</span> {{ m.part?.name }}
              </td>
              <td v-else>
                <RouterLink
                  v-if="m.company"
                  :to="{ name: 'companies.show', params: { id: m.company.id } }"
                >
                  {{ m.company.name }}
                </RouterLink>
              </td>
              <td class="num" :class="m.quantity > 0 ? 'up' : 'down'">{{ signed(m.quantity) }}</td>
              <td class="num">{{ m.stock_after }}</td>
              <td>{{ m.user?.name ?? '—' }}</td>
              <td class="muted">{{ m.note || '—' }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <PaginationBar v-if="meta" :meta="meta" :disabled="loading" @change="load" />
    </template>
  </section>
</template>

<style scoped>
.nowrap {
  white-space: nowrap;
}
.up {
  color: var(--color-success);
  font-weight: 600;
}
.down {
  color: var(--color-danger);
  font-weight: 600;
}
</style>
