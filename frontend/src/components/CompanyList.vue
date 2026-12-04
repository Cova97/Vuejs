<script setup lang="ts">
import { ref } from 'vue'
import { companiesApi } from '@/api/companies'
import { errorMessage, firstError, ValidationError } from '@/api/http'
import type { Company } from '@/types/company'
import { usePaginatedSearch } from '@/composables/usePaginatedSearch'
import PaginationBar from './PaginationBar.vue'

const {
  items: companies,
  meta,
  loading,
  error,
  search,
  status,
  load,
} = usePaginatedSearch(companiesApi.list)
const deleting = ref<number | null>(null)
const toggling = ref<number | null>(null)

async function remove(company: Company) {
  if (!confirm(`¿Borrar ${company.name}?`)) return

  deleting.value = company.id
  error.value = null
  try {
    await companiesApi.remove(company.id)
    await load()
  } catch (e) {
    error.value =
      e instanceof ValidationError
        ? firstError(e.errors, 'No se pudo borrar.')
        : `No se pudo borrar. ${errorMessage(e)}`
  } finally {
    deleting.value = null
  }
}

async function toggleActive(company: Company) {
  const action = company.active ? 'Desactivar' : 'Reactivar'
  if (company.active && !confirm(`¿Desactivar ${company.name}? Su historial se conserva.`)) return

  toggling.value = company.id
  error.value = null
  try {
    await companiesApi.setActive(company.id, !company.active)
    await load()
  } catch (e) {
    error.value = `No se pudo ${action.toLowerCase()}. ${errorMessage(e)}`
  } finally {
    toggling.value = null
  }
}

defineExpose({ load })
</script>

<template>
  <section class="card">
    <div class="card-header">
      <h2>
        Listado
        <span v-if="meta" class="badge badge-muted">{{ meta.total }}</span>
      </h2>
      <div class="filters">
        <select v-model="status" class="input" aria-label="Estado">
          <option value="active">Activas</option>
          <option value="inactive">Desactivadas</option>
          <option value="all">Todas</option>
        </select>
        <input
          v-model="search"
          class="input search"
          type="search"
          placeholder="Buscar por nombre o RFC..."
        />
      </div>
    </div>

    <div v-if="error" class="alert alert-danger">{{ error }}</div>

    <p v-if="loading && !meta" class="muted">Cargando...</p>

    <div
      v-else-if="companies.length === 0 && !search.trim() && status === 'inactive'"
      class="empty-state"
    >
      No hay empresas desactivadas.
    </div>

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
              <span v-if="!company.active" class="badge badge-muted">Desactivada</span>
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
                class="btn btn-secondary btn-sm"
                :disabled="toggling === company.id"
                @click="toggleActive(company)"
              >
                {{ company.active ? 'Desactivar' : 'Reactivar' }}
              </button>
              <button
                class="btn btn-danger btn-sm"
                :disabled="deleting === company.id"
                @click="remove(company)"
              >
                {{ deleting === company.id ? 'Borrando...' : 'Borrar' }}
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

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
.filters {
  display: flex;
  gap: 0.5rem;
}
.filters select {
  width: auto;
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
