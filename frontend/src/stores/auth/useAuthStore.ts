import { getCookies, AuthService } from '@/services'
import type { AuthState, LoginPayload } from '@/types'
import { defineStore } from 'pinia'

export const useAuthStore = defineStore('auth', {
    state: (): AuthState => ({
        user: null,
        loadingUser: true,
    }),

    actions: {
        async loadUser() {
            try {
                const res = await AuthService.fetchUser()
                this.user = res
            } catch {
                this.user = null
            } finally {
                this.loadingUser = false
            }
        },

        async login(credentials: LoginPayload) {
            await getCookies()
            await AuthService.login(credentials)
            await this.loadUser()
        },

        async logout() {
            await AuthService.logout()
            this.user = null
        },

        isLogged(): boolean {
            return !!this.user
        },

        can(permission: string): boolean {
            const perms = this.user?.permissions
            if (!Array.isArray(perms)) return false
            return perms.includes(permission)
        },

        hasAny(permissions: string[]): boolean {
            const perms = this.user?.permissions
            if (!Array.isArray(perms)) return false
            return permissions.some((p) => perms.includes(p))
        },
    },
})
