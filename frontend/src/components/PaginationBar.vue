<script setup lang="ts">
import type { PageMeta } from '@/api/http'

// Componente reutilizable: lo usan la lista de piezas y la de empresas.
// "props" = datos que le pasa el padre. "emit" = avisos que le manda al padre.
defineProps<{
  meta: PageMeta
  disabled?: boolean
}>()

// Cuando el usuario pulsa un botón, avisamos al padre a qué página ir.
// El padre decide cómo cargarla (este componente no sabe nada de la API).
const emit = defineEmits<{ change: [page: number] }>()
</script>

<template>
  <div class="pagination">
    <span class="muted">
      Mostrando {{ meta.from }}–{{ meta.to }} de {{ meta.total }}
    </span>
    <div class="pagination-buttons">
      <button
        class="btn btn-secondary btn-sm"
        :disabled="disabled || meta.current_page <= 1"
        @click="emit('change', meta.current_page - 1)"
      >
        ← Anterior
      </button>
      <span class="page-info">Página {{ meta.current_page }} de {{ meta.last_page }}</span>
      <button
        class="btn btn-secondary btn-sm"
        :disabled="disabled || meta.current_page >= meta.last_page"
        @click="emit('change', meta.current_page + 1)"
      >
        Siguiente →
      </button>
    </div>
  </div>
</template>

<style scoped>
.pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
  margin-top: 1rem;
  padding-top: 1rem;
  border-top: 1px solid var(--color-border);
  font-size: 0.875rem;
}
.pagination-buttons {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}
.page-info {
  color: var(--color-muted);
  white-space: nowrap;
}
</style>
