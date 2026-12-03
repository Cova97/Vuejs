import { createRouter, createWebHistory } from 'vue-router'
import { useAuth } from '@/stores/auth'
import LoginView from '../views/LoginView.vue'
import PartsView from '../views/PartsView.vue'
import PartEditView from '../views/PartEditView.vue'
import CompaniesView from '../views/CompaniesView.vue'
import CompanyDetailView from '../views/CompanyDetailView.vue'
import CompanyEditView from '../views/CompanyEditView.vue'
import AlertsView from '../views/AlertsView.vue'

declare module 'vue-router' {
  interface RouteMeta {
    /** Se puede ver sin sesión. */
    public?: boolean
  }
}

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/login', name: 'login', component: LoginView, meta: { public: true } },

    { path: '/', redirect: '/parts' },

    { path: '/parts', name: 'parts', component: PartsView },
    { path: '/parts/:id/edit', name: 'parts.edit', component: PartEditView },

    { path: '/companies', name: 'companies', component: CompaniesView },
    { path: '/companies/:id', name: 'companies.show', component: CompanyDetailView },
    { path: '/companies/:id/edit', name: 'companies.edit', component: CompanyEditView },

    { path: '/alerts', name: 'alerts', component: AlertsView },
  ],
})

router.beforeEach((to) => {
  const { isLoggedIn } = useAuth()

  if (!to.meta.public && !isLoggedIn.value) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.name === 'login' && isLoggedIn.value) {
    return { name: 'parts' }
  }

  return true
})

export default router
