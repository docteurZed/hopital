import { ref } from 'vue'
import type { Order, OrderDto, OrderListQuery, PaginationMeta } from '@/types'
import { OrdersService } from '@/services'

export function useOrders() {
    const orders = ref<Order[]>([])
    const loading = ref(false)
    const error = ref<string | null>(null)
    const validationErrors = ref<Record<string, string[]>>({})
    const meta = ref<PaginationMeta>({
        current_page: 1,
        last_page: 1,
        per_page: 10,
        total: 0,
    })
    const query = ref<OrderListQuery>({
        page: 1,
        per_page: 10,
    })
    let activeController: AbortController | null = null

    function clearErrors() {
        error.value = null
        validationErrors.value = {}
    }

    async function fetchOrders(params: Partial<OrderListQuery> = {}) {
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
            const response = await OrdersService.getAll(query.value, controller.signal)
            orders.value = response.data
            meta.value = response.meta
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

    async function createOrder(payload: OrderDto) {
        clearErrors()

        try {
            const order = await OrdersService.create(payload)
            await fetchOrders({ page: 1 })
            return order
        } catch (e: any) {
            if (e?.status === 422) {
                validationErrors.value = e.errors
            } else {
                error.value = 'Erreur lors de la création'
            }
            throw e
        }
    }

    async function updateOrder(id: number, payload: Partial<OrderDto>) {
        clearErrors()

        try {
            const updated = await OrdersService.update(id, payload)
            const idx = orders.value.findIndex((p) => p.id === id)
            if (idx !== -1) orders.value[idx] = updated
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

    return {
        orders,
        loading,
        error,
        validationErrors,
        meta,
        query,
        fetchOrders,
        createOrder,
        updateOrder,
    }
}
