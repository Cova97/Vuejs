<script setup lang="ts">
import { watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuth } from '@/stores/auth'
import { useAlerts } from '@/stores/alerts'
import { authApi } from '@/api/auth'

// Menú lateral. Para agregar una sección nueva (por ejemplo Empresas)
// basta con crear su ruta en router/index.ts y agregar un elemento aquí.
interface NavItem {
  label: string
  icon: string
  to?: string // si no tiene ruta, se muestra como "Próximamente"
  showAlerts?: boolean // true = mostrar el contador de alertas junto al nombre
}

const navItems: NavItem[] = [
  { label: 'Piezas', icon: '🔩', to: '/parts' },
  { label: 'Empresas', icon: '🏢', to: '/companies' },
  { label: 'Alertas', icon: '🔔', to: '/alerts', showAlerts: true },
]

// Marca la sección activa: /parts y también /parts/5/edit iluminan "Piezas".
const route = useRoute()
const isActive = (item: NavItem) => !!item.to && route.path.startsWith(item.to)

// Sesión: el nombre del usuario y el botón de cerrar sesión.
const router = useRouter()
const auth = useAuth()

// Contador de alertas de bajo stock (el numerito rojo junto a "Alertas").
// Lo volvemos a pedir cada vez que cambias de página: así, si registras una
// entrada y regresas, el número ya está al día. "immediate" = también al abrir la app.
const alerts = useAlerts()
watch(
  () => route.path,
  () => {
    if (auth.isLoggedIn.value) alerts.refresh()
  },
  { immediate: true },
)

async function logout() {
  try {
    await authApi.logout()
  } finally {
    router.push({ name: 'login' })
  }
}
</script>

<template>
  <!-- Las páginas públicas (el login) se muestran solas, sin menú lateral. -->
  <RouterView v-if="route.meta.public" />

  <div v-else class="layout">
    <aside class="sidebar">
      <div class="brand">
        <span class="brand-logo">VL</span>
        <span>Vuejs lab</span>
      </div>

      <nav>
        <template v-for="item in navItems" :key="item.label">
          <RouterLink
            v-if="item.to"
            :to="item.to"
            class="nav-link"
            :class="{ active: isActive(item) }"
          >
            <span class="nav-icon">{{ item.icon }}</span>
            {{ item.label }}
            <span
              v-if="item.showAlerts && alerts.summary.value.total > 0"
              class="nav-badge"
              :title="`${alerts.summary.value.total} piezas por debajo del mínimo`"
            >
              {{ alerts.summary.value.total }}
            </span>
          </RouterLink>
          <span v-else class="nav-link disabled" title="Próximamente">
            <span class="nav-icon">{{ item.icon }}</span>
            {{ item.label }}
            <small>Pronto</small>
          </span>
        </template>
      </nav>

      <div class="session">
        <span class="session-user" :title="auth.user.value?.email">
          👤 {{ auth.user.value?.name }}
        </span>
        <button type="button" class="logout" @click="logout">Cerrar sesión</button>
      </div>
    </aside>

    <main class="content">
      <RouterView />
    </main>
  </div>
</template>

<style scoped>
.layout {
  display: flex;
  min-height: 100vh;
}

.sidebar {
  width: 230px;
  flex-shrink: 0;
  display: flex;
  flex-direction: column;
  background: var(--color-sidebar);
  color: var(--color-sidebar-text);
  padding: 1.25rem 0.75rem;
}

.brand {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  color: #fff;
  font-weight: 600;
  font-size: 1.05rem;
  padding: 0 0.5rem 1.5rem;
}
.brand-logo {
  display: grid;
  place-items: center;
  width: 32px;
  height: 32px;
  border-radius: 8px;
  background: var(--color-primary);
  font-size: 0.8rem;
}

nav {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.nav-link {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  padding: 0.6rem 0.75rem;
  border-radius: var(--radius-sm);
  color: inherit;
  text-decoration: none;
  font-size: 0.92rem;
  transition: background 0.15s, color 0.15s;
}
.nav-link:hover:not(.disabled) {
  background: rgb(255 255 255 / 0.06);
  color: #fff;
}
.nav-link.active {
  background: rgb(255 255 255 / 0.1);
  color: #fff;
}
.nav-badge {
  margin-left: auto;
  min-width: 1.4rem;
  padding: 0.05rem 0.45rem;
  border-radius: 999px;
  background: var(--color-danger);
  color: #fff;
  font-size: 0.72rem;
  font-weight: 700;
  text-align: center;
}
.nav-link.disabled {
  opacity: 0.5;
  cursor: default;
}
.nav-link small {
  margin-left: auto;
  font-size: 0.65rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

/* El bloque de sesión se va hasta abajo del menú (margin-top: auto). */
.session {
  margin-top: auto;
  padding: 1rem 0.5rem 0;
  border-top: 1px solid rgb(255 255 255 / 0.08);
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  font-size: 0.85rem;
}
.session-user {
  color: #fff;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.logout {
  background: none;
  border: 1px solid rgb(255 255 255 / 0.15);
  border-radius: var(--radius-sm);
  color: inherit;
  padding: 0.4rem 0.6rem;
  cursor: pointer;
  font: inherit;
  text-align: left;
}
.logout:hover {
  background: rgb(255 255 255 / 0.06);
  color: #fff;
}

.content {
  flex: 1;
  min-width: 0;
  padding: 2rem 2.5rem;
  max-width: 1200px;
}

/* En pantallas chicas el menú pasa arriba */
@media (max-width: 768px) {
  .layout {
    flex-direction: column;
  }
  .sidebar {
    width: auto;
    flex-direction: row;
    align-items: center;
    gap: 1rem;
    padding: 0.75rem 1rem;
  }
  .brand {
    padding: 0;
  }
  nav {
    flex-direction: row;
  }
  .session {
    margin: 0 0 0 auto;
    padding: 0;
    border: none;
    flex-direction: row;
    align-items: center;
  }
  .content {
    padding: 1.25rem 1rem;
  }
}
</style>
