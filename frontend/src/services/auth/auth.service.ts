import { api, http } from '@/services'
import type { AuthUser, LoginPayload, NewPasswordPayload, ResetPayload } from '@/types'

export const AuthService = {
    async login(payload: LoginPayload): Promise<void> {
        await http.post<void>('/login', payload)
    },

    async logout(): Promise<void> {
        await http.post<void>('/logout')
    },

    async sendResetLink(payload: ResetPayload): Promise<void> {
        await http.post<void>('/forgot-password', payload)
    },

    async resetPassword(payload: NewPasswordPayload): Promise<void> {
        await http.post<void>('/reset-password', payload)
    },

    async fetchUser(): Promise<AuthUser> {
        const { data } = await api.get<AuthUser>('/user')
        return data
    },
}
