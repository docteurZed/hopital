import { api } from '@/services'
import type { Users, PasswordDto, UserDto } from '@/types'

const RESOURCE = '/admin/profile'

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const ProfileService = {
    async updateInfos(payload: Partial<UserDto>): Promise<Users> {
        const response = await api.put<any>(`${RESOURCE}/infos`, payload)
        return unwrapItem<Users>(response?.data)
    },

    async updatePassword(payload: Partial<PasswordDto>): Promise<Users> {
        const response = await api.put<any>(`${RESOURCE}/password`, payload)
        return unwrapItem<Users>(response?.data)
    },
}
