import { api } from '@/services'
import type { Settings, SettingUpdateDto } from '@/types'

const RESOURCE = '/admin/settings'

function unwrapCollection<T>(payload: any): T[] {
    if (Array.isArray(payload)) return payload as T[]
    if (Array.isArray(payload?.data)) return payload.data as T[]
    return []
}

function unwrapItem<T>(payload: any): T {
    return (payload?.data ?? payload) as T
}

export const SettingsService = {
    async getAll(signal?: AbortSignal) {
        const response = await api.get<any>(RESOURCE, {
            signal,
        })

        return {
            data: unwrapCollection<Settings>(response?.data),
        }
    },

    async update(id: number, payload: SettingUpdateDto): Promise<Settings> {
        const response = await api.put<any>(`${RESOURCE}/${id}`, payload)
        return unwrapItem<Settings>(response?.data)
    },
}
