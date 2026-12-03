<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { authApi } from '@/api/auth'
import { ValidationError } from '@/api/http'

const route = useRoute()
const router = useRouter()

// v-model conecta estos ref con los <input> del formulario.
const email = ref('')
const password = ref('')
const loading = ref(false)
const error = ref<string | null>(null)

async function submit() {
  loading.value = true
  error.value = null

  try {
    await authApi.login(email.value, password.value)

    // Si el router nos mandó aquí desde otra página (?redirect=/companies/3),
    // regresamos a esa página. Si no, a Piezas.
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/parts'
    router.push(redirect)
  } catch (e) {
    if (e instanceof ValidationError) {
      // Laravel manda los errores por campo: { email: ['...'], password: ['...'] }
      error.value = e.errors.email?.[0] ?? e.errors.password?.[0] ?? 'Datos inválidos'
    } else if (String(e).includes('429')) {
      error.value = 'Demasiados intentos. Espera un minuto y vuelve a probar.'
    } else {
      error.value = 'No se pudo conectar con el servidor. ¿Está corriendo php artisan serve?'
    }
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="login-page">
    <form class="card login-card" @submit.prevent="submit">
      <div class="brand">
        <span class="brand-logo">VL</span>
        <h1>Vuejs lab</h1>
      </div>
      <p class="muted">Inicia sesión para ver el inventario.</p>

      <div v-if="error" class="alert alert-danger">{{ error }}</div>

      <div class="field">
        <label for="email">Correo</label>
        <input
          id="email"
          v-model="email"
          type="email"
          class="input"
          autocomplete="username"
          required
          autofocus
        />
      </div>

      <div class="field">
        <label for="password">Contraseña</label>
        <input
          id="password"
          v-model="password"
          type="password"
          class="input"
          autocomplete="current-password"
          required
        />
      </div>

      <button type="submit" class="btn btn-primary" :disabled="loading">
        {{ loading ? 'Entrando...' : 'Entrar' }}
      </button>
    </form>
  </div>
</template>

<style scoped>
.login-page {
  min-height: 100vh;
  display: grid;
  place-items: center;
  padding: 1rem;
}

.login-card {
  width: 100%;
  max-width: 380px;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.brand {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}
.brand h1 {
  margin: 0;
  font-size: 1.3rem;
}
.brand-logo {
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border-radius: 8px;
  background: var(--color-primary);
  color: #fff;
  font-weight: 600;
  font-size: 0.85rem;
}

.login-card .muted {
  margin: 0;
}

.field .input {
  width: 100%;
}

.btn {
  justify-content: center;
}
</style>
