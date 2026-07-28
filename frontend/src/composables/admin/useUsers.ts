import { ref } from 'vue'
import { UsersService } from '@/services'
import type { PaginationMeta, Users, UserDto, UserListQuery, UserListStats, UserRoleCounts } from '@/types'

export function useUsers() {
    const users = ref<Users[]>([])
    const loading = ref(false)
    const error = ref<string | null>(null)
    const validationErrors = ref<Record<string, string[]>>({})
    const meta = ref<PaginationMeta>({
        current_page: 1,
        last_page: 1,
        per_page: 10,
        total: 0,
    })
    const stats = ref<UserListStats>({
        total: 0,
        active: 0,
        inactive: 0,
        clinical: 0,
    })
    const roleCounts = ref<UserRoleCounts>({
        clinical: 0,
        admin: 0,
        tech: 0,
    })
    const query = ref<UserListQuery>({
        page: 1,
        per_page: 10,
        search: '',
        role_group: null,
    })
    let activeController: AbortController | null = null

    function clearErrors() {
        error.value = null
        validationErrors.value = {}
    }

    async function fetchUsers(params: Partial<UserListQuery> = {}) {
        query.value = {
            ...query.value,
            ...params,
        }

        activeController?.abort()
        activeController = new AbortController()
        const controller = activeController

        loading.value = true
        clearErrors()

        try {
            const response = await UsersService.getAll(query.value, controller.signal)
            users.value = response.data
            meta.value = response.meta
            stats.value = response.extra?.stats ?? stats.value
            roleCounts.value = response.extra?.role_counts ?? roleCounts.value
        } catch (e: any) {
            if (e?.name === 'CanceledError' || e?.code === 'ERR_CANCELED') {
                return
            }
            error.value = 'Erreur lors du chargement'
        } finally {
            if (activeController === controller) {
                loading.value = false
            }
        }
    }

    async function createUser(payload: UserDto) {
        clearErrors()

        try {
            const user = await UsersService.create(payload)
            await fetchUsers({ page: 1 })
            return user
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                error.value = 'Erreur lors de la création'
            }
            throw e
        }
    }

    async function updateUser(id: number, payload: Partial<UserDto>) {
        clearErrors()

        try {
            const updated = await UsersService.update(id, payload)
            const idx = users.value.findIndex((u) => u.id === id)
            if (idx !== -1) users.value[idx] = updated
            return updated
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                error.value = 'Erreur lors de la mise à jour'
            }
            throw e
        }
    }

    async function toggleUserStatus(id: number, isActive: boolean) {
        clearErrors()

        try {
            const updated = await UsersService.toggleStatus(id, isActive)
            const idx = users.value.findIndex((u) => u.id === id)
            if (idx !== -1) users.value[idx] = updated
            return updated
        } catch (e: any) {
            error.value = 'Erreur lors de la mise à jour du statut'
            throw e
        }
    }

    async function deleteUser(id: number) {
        clearErrors()

        try {
            await UsersService.delete(id)
            users.value = users.value.filter((u) => u.id !== id)
            meta.value = {
                ...meta.value,
                total: Math.max(0, meta.value.total - 1),
            }
            stats.value = {
                ...stats.value,
                total: Math.max(0, stats.value.total - 1),
            }
        } catch (e: any) {
            error.value = 'Erreur lors de la suppression'
            throw e
        }
    }

    return {
        users,
        loading,
        error,
        validationErrors,
        meta,
        stats,
        roleCounts,
        query,
        fetchUsers,
        createUser,
        updateUser,
        toggleUserStatus,
        deleteUser,
    }
}
