<script setup lang="ts">
import { ref, reactive, computed, watch, onMounted } from 'vue'
import { companiesApi } from '@/api/companies'
import { movementsApi } from '@/api/movements'
import { partsApi } from '@/api/parts'
import { ValidationError } from '@/api/http'
import type { Company, CompanyPart } from '@/types/company'
import type { Part, ValidationErrors } from '@/types/part'
import type { MovementType } from '@/types/movement'
import { useAlerts } from '@/stores/alerts'

// defineModel = "v-model" del componente: el padre le pasa la empresa
// y cuando aquí la reemplazamos, el padre recibe la versión nueva automáticamente.
const company = defineModel<Company>({ required: true })

// Id de una pieza cuyo panel de "Registrar entrada" hay que abrir al cargar
// (lo manda CompanyDetailView cuando venimos de la pantalla de Alertas).
const props = defineProps<{ openEntryFor?: number | null }>()

// Cada vez que cambia el stock, actualizamos el contador de alertas del menú.
const { refresh: refreshAlerts } = useAlerts()

// Avisamos al padre cada vez que el stock cambia, para que recargue el historial.
const emit = defineEmits<{ moved: [] }>()

// Un solo lugar para "el stock cambió": recargar historial (padre) y contador de alertas.
function afterStockChange() {
  emit('moved')
  refreshAlerts()
}

const rows = computed(() => company.value.parts ?? [])
const error = ref<string | null>(null)

// Bajo stock = hay menos unidades que el mínimo configurado.
const isLow = (row: CompanyPart) => row.stock < row.min_stock
const lowCount = computed(() => rows.value.filter(isLow).length)

// ---------- Editar stock en la tabla ----------
// "drafts" guarda lo que el usuario escribe en cada fila antes de guardar.
const drafts = reactive<Record<number, { stock: number; min_stock: number }>>({})
const savingId = ref<number | null>(null)

// Cada vez que llegan piezas nuevas de la API, actualizamos los borradores.
// "oldList" son las piezas como estaban ANTES de este cambio. Si el borrador de una fila
// es distinto de su valor viejo, el usuario la estaba editando y no ha guardado:
// esa la respetamos. Las demás (y las filas nuevas) toman el valor que mandó la API.
watch(
  rows,
  (list, oldList) => {
    const previous = new Map((oldList ?? []).map((r) => [r.id, r]))
    const ids = new Set(list.map((r) => r.id))

    // Filas que ya no existen (por ejemplo, la pieza se quitó): borramos su borrador.
    for (const key of Object.keys(drafts)) {
      if (!ids.has(Number(key))) delete drafts[Number(key)]
    }

    for (const r of list) {
      const d = drafts[r.id]
      const old = previous.get(r.id)
      const editing = !!d && !!old && (d.stock !== old.stock || d.min_stock !== old.min_stock)
      if (!editing) drafts[r.id] = { stock: r.stock, min_stock: r.min_stock }
    }
  },
  { immediate: true },
)

const isDirty = (row: CompanyPart) => {
  const d = drafts[row.id]
  return !!d && (d.stock !== row.stock || d.min_stock !== row.min_stock)
}

async function saveRow(row: CompanyPart) {
  const d = drafts[row.id]
  if (!d) return
  savingId.value = row.id
  error.value = null
  try {
    company.value = await companiesApi.setStock(company.value.id, row.id, d)
    afterStockChange() // si cambió el stock, Laravel lo anotó como "ajuste"
  } catch (e) {
    error.value = e instanceof ValidationError ? firstError(e.errors) : String(e)
  } finally {
    savingId.value = null
  }
}

async function removeRow(row: CompanyPart) {
  if (!confirm(`¿Quitar ${row.name} de ${company.value.name}? La pieza no se borra del catálogo.`))
    return
  savingId.value = row.id
  error.value = null
  try {
    await companiesApi.removePart(company.value.id, row.id)
    // La API responde 204 (sin cuerpo), así que quitamos la fila nosotros.
    company.value = { ...company.value, parts: rows.value.filter((p) => p.id !== row.id) }
    refreshAlerts() // si esa pieza tenía alerta, ya no cuenta
  } catch (e) {
    error.value = `No se pudo quitar: ${e}`
  } finally {
    savingId.value = null
  }
}

// ---------- Asignar una pieza nueva ----------
const allParts = ref<Part[]>([])
// Solo ofrecemos las piezas que esta empresa todavía no tiene.
const availableParts = computed(() => {
  const assigned = new Set(rows.value.map((r) => r.id))
  return allParts.value.filter((p) => !assigned.has(p.id))
})

const newRow = reactive({ part_id: null as number | null, stock: 0, min_stock: 0 })
const adding = ref(false)
const addErrors = ref<ValidationErrors>({})

async function addPart() {
  if (newRow.part_id === null) {
    addErrors.value = { part_id: ['Elige una pieza.'] }
    return
  }
  adding.value = true
  addErrors.value = {}
  error.value = null
  try {
    company.value = await companiesApi.setStock(company.value.id, newRow.part_id, {
      stock: newRow.stock,
      min_stock: newRow.min_stock,
    })
    Object.assign(newRow, { part_id: null, stock: 0, min_stock: 0 })
    afterStockChange()
  } catch (e) {
    if (e instanceof ValidationError) addErrors.value = e.errors
    else error.value = String(e)
  } finally {
    adding.value = false
  }
}

// ---------- Registrar una entrada / salida / ajuste ----------
// "movement.row" es la pieza a la que le estamos registrando el movimiento
// (null = el panel está cerrado).
const movement = reactive({
  row: null as CompanyPart | null,
  type: 'entrada' as MovementType,
  quantity: 1,
  note: '',
})
const moving = ref(false)
const moveErrors = ref<ValidationErrors>({})

function openMovement(row: CompanyPart, type: MovementType) {
  // En un ajuste proponemos el stock actual; en entrada/salida, 1.
  Object.assign(movement, { row, type, quantity: type === 'ajuste' ? row.stock : 1, note: '' })
  moveErrors.value = {}
}

function closeMovement() {
  movement.row = null
}

// Si nos pidieron abrir la entrada de una pieza (venimos de Alertas), la abrimos
// UNA sola vez, proponiendo como cantidad lo que le falta para llegar al mínimo.
let entryOpened = false
watch(
  rows,
  (list) => {
    if (entryOpened || !props.openEntryFor) return
    const row = list.find((r) => r.id === props.openEntryFor)
    if (!row) return
    entryOpened = true
    openMovement(row, 'entrada')
    movement.quantity = Math.max(row.min_stock - row.stock, 1)
  },
  { immediate: true },
)

async function saveMovement() {
  if (!movement.row) return
  moving.value = true
  moveErrors.value = {}
  error.value = null
  try {
    await movementsApi.register(company.value.id, movement.row.id, {
      type: movement.type,
      quantity: movement.quantity,
      note: movement.note,
    })
    // Volvemos a pedir la empresa para ver el stock nuevo en la tabla.
    company.value = await companiesApi.get(company.value.id)
    closeMovement()
    afterStockChange()
  } catch (e) {
    if (e instanceof ValidationError) moveErrors.value = e.errors
    else error.value = String(e)
  } finally {
    moving.value = false
  }
}

const movementTitles: Record<MovementType, string> = {
  entrada: 'Registrar entrada',
  salida: 'Registrar salida',
  ajuste: 'Ajustar stock (conteo físico)',
}

function firstError(errors: ValidationErrors) {
  return Object.values(errors)[0]?.[0] ?? 'Datos inválidos'
}

onMounted(async () => {
  try {
    allParts.value = await partsApi.all()
  } catch (e) {
    error.value = `No se pudieron cargar las piezas: ${e}`
  }
})
</script>

<template>
  <section class="card">
    <div class="card-header">
      <h2>
        Stock de piezas
        <span class="badge badge-muted">{{ rows.length }}</span>
        <span v-if="lowCount" class="badge badge-warning">{{ lowCount }} con bajo stock</span>
      </h2>
    </div>

    <div v-if="error" class="alert alert-danger">{{ error }}</div>

    <!-- Formulario para asignar una pieza a esta empresa -->
    <form class="add-row" @submit.prevent="addPart">
      <div class="field grow">
        <label for="new-part">Pieza</label>
        <select
          id="new-part"
          v-model="newRow.part_id"
          class="input"
          :class="{ 'has-error': addErrors.part_id }"
        >
          <option :value="null" disabled>
            {{ availableParts.length ? 'Elige una pieza...' : 'Ya tiene todas las piezas' }}
          </option>
          <option v-for="p in availableParts" :key="p.id" :value="p.id">
            {{ p.sku }} — {{ p.name }}
          </option>
        </select>
        <small v-if="addErrors.part_id" class="field-error">{{ addErrors.part_id[0] }}</small>
      </div>
      <div class="field small">
        <label for="new-stock">Stock</label>
        <input
          id="new-stock"
          v-model.number="newRow.stock"
          type="number"
          min="0"
          class="input"
          :class="{ 'has-error': addErrors.stock }"
        />
        <small v-if="addErrors.stock" class="field-error">{{ addErrors.stock[0] }}</small>
      </div>
      <div class="field small">
        <label for="new-min">Mínimo</label>
        <input
          id="new-min"
          v-model.number="newRow.min_stock"
          type="number"
          min="0"
          class="input"
          :class="{ 'has-error': addErrors.min_stock }"
        />
        <small v-if="addErrors.min_stock" class="field-error">{{ addErrors.min_stock[0] }}</small>
      </div>
      <button type="submit" class="btn btn-primary" :disabled="adding || !availableParts.length">
        {{ adding ? 'Agregando...' : '+ Agregar' }}
      </button>
    </form>

    <!-- Panel para registrar un movimiento (aparece al pulsar Entrada / Salida) -->
    <form v-if="movement.row" class="move-panel" @submit.prevent="saveMovement">
      <div class="move-head">
        <strong>{{ movementTitles[movement.type] }}</strong>
        <span class="muted">
          {{ movement.row.sku }} — {{ movement.row.name }} · stock actual:
          {{ movement.row.stock }}
        </span>
      </div>
      <div class="move-fields">
        <div class="field small">
          <label for="move-type">Tipo</label>
          <select id="move-type" v-model="movement.type" class="input">
            <option value="entrada">Entrada (+)</option>
            <option value="salida">Salida (−)</option>
            <option value="ajuste">Ajuste (=)</option>
          </select>
        </div>
        <div class="field small">
          <label for="move-qty">{{ movement.type === 'ajuste' ? 'Stock contado' : 'Cantidad' }}</label>
          <input
            id="move-qty"
            v-model.number="movement.quantity"
            type="number"
            :min="movement.type === 'ajuste' ? 0 : 1"
            class="input"
            :class="{ 'has-error': moveErrors.quantity }"
          />
        </div>
        <div class="field grow">
          <label for="move-note">Nota (opcional)</label>
          <input
            id="move-note"
            v-model="movement.note"
            type="text"
            maxlength="255"
            placeholder="Ej. Factura 123, pedido de taller..."
            class="input"
            :class="{ 'has-error': moveErrors.note }"
          />
        </div>
        <button type="submit" class="btn btn-primary" :disabled="moving">
          {{ moving ? 'Guardando...' : 'Guardar' }}
        </button>
        <button type="button" class="btn btn-secondary" :disabled="moving" @click="closeMovement">
          Cancelar
        </button>
      </div>
      <small v-if="moveErrors.quantity" class="field-error">{{ moveErrors.quantity[0] }}</small>
      <small v-if="moveErrors.type" class="field-error">{{ moveErrors.type[0] }}</small>
      <small v-if="moveErrors.note" class="field-error">{{ moveErrors.note[0] }}</small>
    </form>

    <div v-if="rows.length === 0" class="empty-state">
      Esta empresa todavía no tiene piezas. Agrega la primera con el formulario de arriba.
    </div>

    <div v-else class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>SKU</th>
            <th>Pieza</th>
            <th class="num">Stock</th>
            <th class="num">Mínimo</th>
            <th>Estado</th>
            <th class="actions">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.id" :class="{ low: isLow(row) }">
            <td class="mono">{{ row.sku }}</td>
            <td>{{ row.name }}</td>
            <td class="num">
              <input
                v-if="drafts[row.id]"
                v-model.number="drafts[row.id]!.stock"
                type="number"
                min="0"
                class="input cell-input"
              />
            </td>
            <td class="num">
              <input
                v-if="drafts[row.id]"
                v-model.number="drafts[row.id]!.min_stock"
                type="number"
                min="0"
                class="input cell-input"
              />
            </td>
            <td>
              <span v-if="isLow(row)" class="badge badge-warning">Bajo stock</span>
              <span v-else-if="row.stock === 0" class="badge badge-danger">Sin stock</span>
              <span v-else class="badge badge-success">OK</span>
            </td>
            <td class="actions">
              <button
                class="btn btn-secondary btn-sm"
                title="Registrar entrada"
                :disabled="savingId === row.id"
                @click="openMovement(row, 'entrada')"
              >
                + Entrada
              </button>
              <button
                class="btn btn-secondary btn-sm"
                title="Registrar salida"
                :disabled="savingId === row.id || row.stock === 0"
                @click="openMovement(row, 'salida')"
              >
                − Salida
              </button>
              <button
                v-if="isDirty(row)"
                class="btn btn-primary btn-sm"
                :disabled="savingId === row.id"
                @click="saveRow(row)"
              >
                {{ savingId === row.id ? 'Guardando...' : 'Guardar' }}
              </button>
              <button
                class="btn btn-danger btn-sm"
                :disabled="savingId === row.id"
                @click="removeRow(row)"
              >
                Quitar
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>

<style scoped>
.card-header h2 {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
}
.add-row {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  flex-wrap: wrap;
  padding: 1rem;
  margin-bottom: 1rem;
  background: var(--color-bg);
  border-radius: var(--radius-sm);
}
.add-row .grow {
  flex: 1 1 240px;
}
.add-row .small {
  width: 110px;
}
/* El botón se alinea con los inputs (no con las etiquetas) */
.add-row .btn {
  margin-top: 1.55rem;
}
.cell-input {
  width: 90px;
  padding: 0.35rem 0.5rem;
  text-align: right;
}
.move-panel {
  padding: 1rem;
  margin-bottom: 1rem;
  border: 1px solid var(--color-primary);
  background: var(--color-primary-soft);
  border-radius: var(--radius-sm);
}
.move-head {
  display: flex;
  gap: 0.75rem;
  flex-wrap: wrap;
  align-items: baseline;
  margin-bottom: 0.75rem;
}
.move-fields {
  display: flex;
  align-items: flex-end;
  gap: 0.75rem;
  flex-wrap: wrap;
}
.move-fields .grow {
  flex: 1 1 220px;
}
.move-fields .small {
  width: 140px;
}
tr.low {
  background: var(--color-warning-soft);
}
</style>
