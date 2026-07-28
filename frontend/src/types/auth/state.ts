import type { Users } from '@/types'

export interface AuthState {
    user: Users | null
    loadingUser: boolean
}
