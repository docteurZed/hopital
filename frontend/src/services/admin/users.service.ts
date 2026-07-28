import { api } from '@/services'
import type { PaginatedResponse, PaginationMeta, Users, UserDto, UserListQuery, UserListStats, UserRoleCounts } from '@/types'

const RESOURCE = '/admin/users'

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

function normalizeListResponse(payload: any): PaginatedResponse<Users, { stats: UserListStats; role_counts: UserRoleCounts }> {
    return {
        data: Array.isArray(payload?.data) ? payload.data : [],
        meta: (payload?.meta ?? {
            current_page: 1,
            last_page: 1,
            per_page: 10,
            total: 0,
        }) as PaginationMeta,
        extra: {
            stats: payload?.stats ?? { total: 0, active: 0, inactive: 0, clinical: 0 },
            role_counts: payload?.role_counts ?? { clinical: 0, admin: 0, tech: 0 },
        },
    }
}

export const UsersService = {
    async getAll(params: UserListQuery = {}, signal?: AbortSignal): Promise<PaginatedResponse<Users, { stats: UserListStats; role_counts: UserRoleCounts }>> {
        const response = await api.get<any>(RESOURCE, {
            params,
            signal,
        })
        return normalizeListResponse(response)
    },

    async getById(id: number): Promise<Users> {
        const response = await api.get<any>(`${RESOURCE}/${id}`)
        return unwrapItem<Users>(response?.data)
    },

    async create(payload: UserDto): Promise<Users> {
        const response = await api.post<any>(RESOURCE, payload)
        return unwrapItem<Users>(response?.data)
    },

    async update(id: number, payload: Partial<UserDto>): Promise<Users> {
        const response = await api.put<any>(`${RESOURCE}/${id}`, payload)
        return unwrapItem<Users>(response?.data)
    },

    async toggleStatus(id: number, isActive: boolean): Promise<Users> {
        const response = await api.put<any>(`${RESOURCE}/${id}/status`, { is_active: isActive })
        return unwrapItem<Users>(response?.data)
    },

    async delete(id: number): Promise<void> {
        await api.delete(`${RESOURCE}/${id}`)
    },
}
