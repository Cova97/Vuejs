<script setup lang="ts">
import { ref, watch, onMounted } from 'vue'
import { companiesApi } from '@/api/companies'
import { ValidationError, type PageMeta } from '@/api/http'
import type { Company } from '@/types/company'
import PaginationBar from './PaginationBar.vue'

// Solo guardamos las companies de la página actual (ya no todas).
const companies = ref<Company[]>([])
// Info de la página que manda Laravel: página actual, última, total...
const meta = ref<PageMeta | null>(null)
const page = ref(1)
const loading = ref(true)
const error = ref<string | null>(null)
const deleting = ref<number | null>(null)

// Texto del buscador. Antes filtrábamos aquí en el navegador, pero ahora
// solo tenemos UNA página: hay que pedirle a Laravel que busque en todas.
const search = ref('')

async function load(p = page.value) {
  loading.value = true
  error.value = null
  try {
    const res = await companiesApi.list(p, search.value)

    // Si borramos el último registro de la última página, esa página queda vacía:
    // regresamos a la nueva última página.
    if (res.data.length === 0 && p > 1) return load(res.meta.last_page)

    companies.value = res.data
    meta.value = res.meta
    page.value = res.meta.current_page
  } catch (e) {
    error.value = String(e)
  } finally {
    loading.value = false
  }
}

// "Debounce": esperamos 300 ms después de la última tecla antes de buscar,
// para no hacer una petición por cada letra que se escribe.
let timer: ReturnType<typeof setTimeout> | undefined
watch(search, () => {
  clearTimeout(timer)
  // Al cambiar la búsqueda volvemos a la página 1.
  timer = setTimeout(() => load(1), 300)
})

async function remove(company: Company) {
  if (!confirm(`¿Borrar ${company.name}?`)) return

  deleting.value = company.id
  error.value = null
  try {
    await companiesApi.remove(company.id)
    // Recargamos la página para que el siguiente registro ocupe el lugar del borrado.
    await load()
  } catch (e) {
    // 422 = Laravel no dejó borrarla (tiene stock o historial): mostramos su mensaje.
    error.value =
      e instanceof ValidationError
        ? (Object.values(e.errors)[0]?.[0] ?? 'No se pudo borrar.')
        : `No se pudo borrar: ${e}`
  } finally {
    deleting.value = null
  }
}

onMounted(load)

defineExpose({ load })
</script>

<template>
  <section class="card">
    <div class="card-header">
      <h2>
        Listado
        <span v-if="meta" class="badge badge-muted">{{ meta.total }}</span>
      </h2>
      <input v-model="search" class="input search" type="search" placeholder="Buscar por nombre o RFC..." />
    </div>

    <div v-if="error" class="alert alert-danger">{{ error }}</div>

    <!-- "Cargando..." solo la primera vez; al cambiar de página dejamos la tabla visible. -->
    <p v-if="loading && !meta" class="muted">Cargando...</p>

    <div v-else-if="companies.length === 0 && !search.trim()" class="empty-state">
      Aún no hay empresas registradas. Crea la primera con <strong>+ Nueva empresa</strong>.
    </div>

    <div v-else-if="companies.length === 0" class="empty-state">
      Ninguna empresa coincide con "{{ search }}".
    </div>

    <div v-else class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Nombre</th>
            <th>RFC</th>
            <th>Teléfono</th>
            <th>Dirección</th>
            <th class="actions">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="company in companies" :key="company.id">
            <td>
              <RouterLink :to="{ name: 'companies.show', params: { id: company.id } }" class="name">
                {{ company.name }}
              </RouterLink>
            </td>
            <td class="mono">{{ company.rfc }}</td>
            <td>{{ company.phone || '—' }}</td>
            <td class="muted">{{ company.address || '—' }}</td>
            <td class="actions">
              <RouterLink
                :to="{ name: 'companies.show', params: { id: company.id } }"
                class="btn btn-secondary btn-sm"
              >
                Ver stock
              </RouterLink>
              <RouterLink
                :to="{ name: 'companies.edit', params: { id: company.id } }"
                class="btn btn-secondary btn-sm"
              >
                Editar
              </RouterLink>
              <button
                class="btn btn-danger btn-sm"
                @click="remove(company)"
                :disabled="deleting === company.id"
              >
                {{ deleting === company.id ? 'Borrando...' : 'Borrar' }}
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Solo mostramos la barra si hay más de una página. -->
    <PaginationBar
      v-if="meta && meta.last_page > 1"
      :meta="meta"
      :disabled="loading"
      @change="load"
    />
  </section>
</template>

<style scoped>
.card-header h2 {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}
.search {
  max-width: 280px;
}
.name {
  font-weight: 500;
  text-decoration: none;
}
.name:hover {
  text-decoration: underline;
}
</style>
