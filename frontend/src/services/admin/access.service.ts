import { api } from '@/services'
import type { RoleWithPermissions } from '@/types'

const ROLES_RESOURCE = '/admin/roles'
const PERMISSIONS_RESOURCE = '/admin/permissions'

function unwrapCollection<T>(payload: any): T[] {
    if (Array.isArray(payload)) return payload as T[]
    if (Array.isArray(payload?.data)) return payload.data as T[]
    return []
}

export const AccessService = {
    async getRoles(): Promise<RoleWithPermissions[]> {
        const response = await api.get<any>(ROLES_RESOURCE)
        return unwrapCollection<RoleWithPermissions>(response?.data)
    },

    async getPermissions(): Promise<string[]> {
        const response = await api.get<any>(PERMISSIONS_RESOURCE)
        return unwrapCollection<string>(response?.data)
    },
}
