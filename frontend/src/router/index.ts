import { createRouter, createWebHistory } from 'vue-router'
import { useAuth } from '@/stores/auth'
import LoginView from '../views/LoginView.vue'
import PartsView from '../views/PartsView.vue'
import PartEditView from '../views/PartEditView.vue'
import CompaniesView from '../views/CompaniesView.vue'
import CompanyDetailView from '../views/CompanyDetailView.vue'
import CompanyEditView from '../views/CompanyEditView.vue'
import AlertsView from '../views/AlertsView.vue'

// "meta" son datos extra que le pegamos a una ruta. Aquí le decimos a TypeScript
// que nuestras rutas pueden tener meta.public (true = se puede ver sin sesión).
declare module 'vue-router' {
  interface RouteMeta {
    public?: boolean
  }
}

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    // La única página que se ve sin sesión.
    { path: '/login', name: 'login', component: LoginView, meta: { public: true } },

    // La página de inicio manda directo a Piezas.
    { path: '/', redirect: '/parts' },

    { path: '/parts', name: 'parts', component: PartsView },
    { path: '/parts/:id/edit', name: 'parts.edit', component: PartEditView },

    { path: '/companies', name: 'companies', component: CompaniesView },
    { path: '/companies/:id', name: 'companies.show', component: CompanyDetailView },
    { path: '/companies/:id/edit', name: 'companies.edit', component: CompanyEditView },

    { path: '/alerts', name: 'alerts', component: AlertsView },
  ],
})

// "Guardia" que se ejecuta ANTES de entrar a cualquier página.
// Lo que regresa decide a dónde va el usuario:
//   - true      -> lo dejamos pasar
//   - una ruta  -> lo mandamos a esa ruta en su lugar
router.beforeEach((to) => {
  const { isLoggedIn } = useAuth()

  // Sin sesión y la página es privada -> al login (recordando a dónde quería ir).
  if (!to.meta.public && !isLoggedIn.value) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  // Ya tiene sesión y quiere ver el login -> no tiene caso, a Piezas.
  if (to.name === 'login' && isLoggedIn.value) {
    return { name: 'parts' }
  }

  return true
})

export default router
