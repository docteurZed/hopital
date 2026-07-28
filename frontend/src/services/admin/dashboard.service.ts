import { api } from '@/services'

const RESOURCE = '/dashboard'

export const DashboardService = {
    async getStats() {
        const { data } = await api.get(RESOURCE)
        return data
    },

    async getSidebarStats() {
        const { data } = await api.get(`${RESOURCE}/sidebar-stats`)
        return data
    },
}
