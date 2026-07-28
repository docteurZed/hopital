// services/prestation-units.service.ts
import { api } from '@/services'
import type {
	PaginationMeta,
	PrestationUnits,
	PrestationUnitValidityDto,
	PrestationUnitPriceDto,
	PrestationUnitPrice,
	PrestationUnitListQuery,
} from '@/types'

const RESOURCE = '/admin/prestation-units'

function unwrapCollection<T>(payload: any): T[] {
	if (Array.isArray(payload)) return payload as T[]
	if (Array.isArray(payload?.data)) return payload.data as T[]
	return []
}

function unwrapItem<T>(payload: any): T {
	return (payload?.data ?? payload) as T
}

export const PrestationUnitsService = {
	async getAll(params: PrestationUnitListQuery = {}, signal?: AbortSignal) {
		const response = await api.get<any>(RESOURCE, { params, signal })

		return {
			data: unwrapCollection<PrestationUnits>(response?.data),
			meta: (response?.meta ?? {}) as PaginationMeta,
			extra: { stats: response?.stats ?? null },
		}
	},

	async getById(id: number): Promise<PrestationUnits> {
		const response = await api.get<any>(`${RESOURCE}/${id}`)
		return unwrapItem<PrestationUnits>(response?.data)
	},

	async updateValidity(id: number, payload: PrestationUnitValidityDto): Promise<PrestationUnits> {
		const response = await api.patch<any>(`${RESOURCE}/${id}/validity`, payload)
		return unwrapItem<PrestationUnits>(response?.data)
	},

	async addPrice(prestationUnitId: number, payload: PrestationUnitPriceDto): Promise<PrestationUnitPrice> {
		const response = await api.post<any>(`${RESOURCE}/${prestationUnitId}/prices`, payload)
		return unwrapItem<PrestationUnitPrice>(response?.data)
	},

	async updatePrice(prestationUnitId: number, priceId: number, payload: PrestationUnitPriceDto): Promise<PrestationUnitPrice> {
		const response = await api.put<any>(`${RESOURCE}/${prestationUnitId}/prices/${priceId}`, payload)
		return unwrapItem<PrestationUnitPrice>(response?.data)
	},

	async deletePrice(prestationUnitId: number, priceId: number): Promise<void> {
		await api.delete(`${RESOURCE}/${prestationUnitId}/prices/${priceId}`)
	},
}