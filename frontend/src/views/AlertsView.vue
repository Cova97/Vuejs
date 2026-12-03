<script setup lang="ts">
import { ref, watch, onMounted } from 'vue'
import { alertsApi } from '@/api/alerts'
import type { PageMeta } from '@/api/http'
import type { StockAlert } from '@/types/alert'
import { useAlerts } from '@/stores/alerts'
import PaginationBar from '@/components/PaginationBar.vue'

const alerts = ref<StockAlert[]>([])
const meta = ref<PageMeta | null>(null)
const page = ref(1)
const loading = ref(true)
const error = ref<string | null>(null)

// Filtro por empresa: null = todas.
const companyId = ref<number | null>(null)

// El resumen (total y alertas por empresa) lo compartimos con el menú.
// Lo usamos para llenar el <select> solo con las empresas que tienen alertas.
const { summary, refresh } = useAlerts()

async function load(p = page.value) {
  loading.value = true
  error.value = null
  try {
    const res = await alertsApi.list(p, companyId.value)
    alerts.value = res.data
    meta.value = res.meta
    page.value = res.meta.current_page
  } catch (e) {
    error.value = String(e)
  } finally {
    loading.value = false
  }
}

// Al cambiar de empresa en el filtro, volvemos a la página 1.
watch(companyId, () => load(1))

onMounted(() => {
  load(1)
  refresh()
})
</script>

<template>
  <header class="page-header">
    <div>
      <h1>Alertas de bajo stock</h1>
      <p>Piezas que tienen menos stock que el mínimo de su empresa. Las que más les falta van primero.</p>
    </div>
  </header>

  <section class="card">
    <div class="toolbar">
      <div class="field">
        <label for="alert-company">Empresa</label>
        <select id="alert-company" v-model="companyId" class="input">
          <option :value="null">Todas ({{ summary.total }})</option>
          <option v-for="c in summary.companies" :key="c.id" :value="c.id">
            {{ c.name }} ({{ c.alerts }})
          </option>
        </select>
      </div>
    </div>

    <div v-if="error" class="alert alert-danger">Error: {{ error }}</div>

    <p v-else-if="loading && !alerts.length" class="muted">Cargando...</p>

    <div v-else-if="!alerts.length" class="empty-state">
      🎉 No hay piezas por debajo del mínimo. Todo en orden.
    </div>

    <template v-else>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Empresa</th>
              <th>SKU</th>
              <th>Pieza</th>
              <th class="num">Stock</th>
              <th class="num">Mínimo</th>
              <th class="num">Faltan</th>
              <th class="actions">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="a in alerts" :key="`${a.company.id}-${a.part.id}`">
              <td>
                <RouterLink :to="{ name: 'companies.show', params: { id: a.company.id } }">
                  {{ a.company.name }}
                </RouterLink>
              </td>
              <td class="mono">{{ a.part.sku }}</td>
              <td>{{ a.part.name }}</td>
              <td class="num">
                <span v-if="a.stock === 0" class="badge badge-danger">0</span>
                <template v-else>{{ a.stock }}</template>
              </td>
              <td class="num">{{ a.min_stock }}</td>
              <td class="num">
                <span class="badge badge-warning">{{ a.missing }}</span>
              </td>
              <td class="actions">
                <!--
                  Vamos al detalle de la empresa con ?entrada=<id de la pieza>.
                  CompanyStock lee ese dato y abre solo el panel "Registrar entrada"
                  con la cantidad que falta ya escrita.
                -->
                <RouterLink
                  :to="{
                    name: 'companies.show',
                    params: { id: a.company.id },
                    query: { entrada: a.part.id },
                  }"
                  class="btn btn-primary btn-sm"
                >
                  + Registrar entrada
                </RouterLink>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <PaginationBar v-if="meta" :meta="meta" :disabled="loading" @change="load" />
    </template>
  </section>
</template>

<style scoped>
.toolbar {
  display: flex;
  gap: 1rem;
  margin-bottom: 1rem;
}
.toolbar .field {
  width: 280px;
}
</style>
