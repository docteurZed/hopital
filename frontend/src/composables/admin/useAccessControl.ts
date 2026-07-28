import { ref } from 'vue'
import { AccessService } from '@/services'
import type { RoleWithPermissions } from '@/types'

export function useAccessControl() {
    const roles = ref<RoleWithPermissions[]>([])
    const permissions = ref<string[]>([])
    const loading = ref(false)
    const error = ref<string | null>(null)

    async function fetchAccessData() {
        loading.value = true
        error.value = null

        try {
            const [rolesData, permissionsData] = await Promise.all([
                AccessService.getRoles(),
                AccessService.getPermissions(),
            ])
            roles.value = rolesData
            permissions.value = permissionsData
        } catch {
            error.value = 'Erreur lors du chargement des roles et permissions.'
        } finally {
            loading.value = false
        }
    }

    return {
        roles,
        permissions,
        loading,
        error,
        fetchAccessData,
    }
}
