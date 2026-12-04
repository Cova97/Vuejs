<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import CompanyStock from '@/components/CompanyStock.vue'
import MovementHistory from '@/components/MovementHistory.vue'
import { companiesApi } from '@/api/companies'
import { errorMessage, NotFoundError } from '@/api/http'
import type { Company } from '@/types/company'

const route = useRoute()

const company = ref<Company | null>(null)
const loading = ref(true)
const notFound = ref(false)
const error = ref<string | null>(null)

const historyKey = ref(0)
const reactivating = ref(false)

async function reactivate() {
  if (!company.value) return
  reactivating.value = true
  error.value = null
  try {
    const updated = await companiesApi.setActive(company.value.id, true)
    company.value = { ...company.value, active: updated.active }
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    reactivating.value = false
  }
}

// ?entrada=<id de pieza> llega desde la pantalla de Alertas.
const entryPartId = route.query.entrada ? Number(route.query.entrada) : null

onMounted(async () => {
  try {
    company.value = await companiesApi.get(route.params.id as string)
  } catch (e) {
    if (e instanceof NotFoundError) notFound.value = true
    else error.value = errorMessage(e)
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <RouterLink :to="{ name: 'companies' }" class="back-link">← Volver a empresas</RouterLink>

  <p v-if="loading" class="muted">Cargando...</p>

  <div v-else-if="notFound" class="card empty-state">
    Esa empresa no existe.
    <p><RouterLink :to="{ name: 'companies' }">Volver a la lista</RouterLink></p>
  </div>

  <div v-else-if="error && !company" class="alert alert-danger">Error: {{ error }}</div>

  <template v-else-if="company">
    <div v-if="error" class="alert alert-danger">{{ error }}</div>

    <header class="page-header">
      <div>
        <h1>
          {{ company.name }}
          <span v-if="!company.active" class="badge badge-muted">Desactivada</span>
        </h1>
        <p class="mono">{{ company.rfc }}</p>
      </div>
      <div class="header-actions">
        <button
          v-if="!company.active"
          class="btn btn-primary"
          :disabled="reactivating"
          @click="reactivate"
        >
          {{ reactivating ? 'Reactivando...' : 'Reactivar' }}
        </button>
        <RouterLink
          :to="{ name: 'companies.edit', params: { id: company.id } }"
          class="btn btn-secondary"
        >
          Editar datos
        </RouterLink>
      </div>
    </header>

    <div class="card info">
      <div>
        <span class="label">Teléfono</span>
        {{ company.phone || '—' }}
      </div>
      <div>
        <span class="label">Dirección</span>
        {{ company.address || '—' }}
      </div>
    </div>

    <CompanyStock v-model="company" :open-entry-for="entryPartId" @moved="historyKey++" />

    <MovementHistory :company-id="company.id" :reload-key="historyKey" />
  </template>
</template>

<style scoped>
.header-actions {
  display: flex;
  gap: 0.5rem;
}
.info {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1rem;
}
.label {
  display: block;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--color-muted);
  margin-bottom: 0.25rem;
}
</style>
