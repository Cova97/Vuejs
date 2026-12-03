import { request } from './http'
import { useAuth } from '@/stores/auth'
import type { User } from '@/types/user'

interface LoginResponse {
  token: string
  user: User
}

export const authApi = {
  // POST /api/login -> si sale bien, guardamos token y usuario en el store.
  async login(email: string, password: string): Promise<User> {
    const res = await request<LoginResponse>('/api/login', {
      method: 'POST',
      body: JSON.stringify({ email, password }),
    })
    useAuth().setSession(res.token, res.user)
    return res.user
  },

  // POST /api/logout -> Laravel borra el token. Pase lo que pase, limpiamos la sesión local.
  async logout(): Promise<void> {
    try {
      await request<void>('/api/logout', { method: 'POST' })
    } finally {
      useAuth().clearSession()
    }
  },
}
