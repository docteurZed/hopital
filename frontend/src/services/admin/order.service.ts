import { PatientFlowService } from '@/services'
import type { CreateOrderPayload, OrderV2ListQuery, OrderV2Record } from '@/types'

export const OrderService = {
    getAll(params: OrderV2ListQuery = {}, signal?: AbortSignal) {
        return PatientFlowService.getOrders(params, signal)
    },

    getById(id: number): Promise<OrderV2Record> {
        return PatientFlowService.getOrder(id)
    },

    create(payload: CreateOrderPayload): Promise<OrderV2Record> {
        return PatientFlowService.createOrder(payload)
    },

    update(id: number, payload: Partial<OrderV2Record>): Promise<OrderV2Record> {
        return PatientFlowService.updateOrder(id, payload)
    },
}
