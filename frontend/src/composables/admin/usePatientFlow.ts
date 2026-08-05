import { ref } from 'vue'
import type {
    CreateOrderPayload,
    OpenVisitPayload,
    OrderV2ListQuery,
    OrderV2Record,
    PaginationMeta,
    VisitV2ListQuery,
    VisitV2Record,
} from '@/types'
import { PatientFlowService, type PatientContextRecord } from '@/services'

export function usePatientFlow() {
    const visits = ref<VisitV2Record[]>([])
    const orders = ref<OrderV2Record[]>([])
    const loadingVisits = ref(false)
    const loadingOrders = ref(false)
    const error = ref<string | null>(null)
    const validationErrors = ref<Record<string, string[]>>({})

    const visitsMeta = ref<PaginationMeta>({
        current_page: 1,
        last_page: 1,
        per_page: 10,
        total: 0,
    })

    const visitStats = ref({
        total: 0,
        today_visits: 0,
        today_waiting_visits: 0,
    })

    const ordersMeta = ref<PaginationMeta>({
        current_page: 1,
        last_page: 1,
        per_page: 10,
        total: 0,
    })

    const visitQuery = ref<VisitV2ListQuery>({
        page: 1,
        per_page: 10,
        search: '',
        status: '',
        date: '',
        patient_id: null,
        unit_id: null,
        order_type: '',
    })

    const orderQuery = ref<OrderV2ListQuery>({
        page: 1,
        per_page: 10,
        visit_id: null,
        destination_unit_id: null,
        status: '',
        type: '',
    })

    // Contexte patient (étape "recherche -> décision" du flux d'admission)
    const patientContext = ref<PatientContextRecord | null>(null)
    const loadingContext = ref(false)

    let visitController: AbortController | null = null
    let orderController: AbortController | null = null

    function clearErrors() {
        error.value = null
        validationErrors.value = {}
    }

    async function fetchVisits(params: Partial<VisitV2ListQuery> = {}) {
        visitQuery.value = { ...visitQuery.value, ...params }

        visitController?.abort()
        visitController = new AbortController()
        const controller = visitController

        loadingVisits.value = true
        clearErrors()

        try {
            const response = await PatientFlowService.getVisits(visitQuery.value, controller.signal)
            visits.value = response.data
            visitsMeta.value = response.meta
            visitStats.value = response.extra?.stats ?? visitStats.value
        } catch (e: any) {
            if (e?.name === 'CanceledError' || e?.code === 'ERR_CANCELED') return
            error.value = 'Erreur lors du chargement des visites'
        } finally {
            if (visitController === controller) {
                loadingVisits.value = false
            }
        }
    }

    async function fetchOrders(params: Partial<OrderV2ListQuery> = {}) {
        orderQuery.value = { ...orderQuery.value, ...params }

        orderController?.abort()
        orderController = new AbortController()
        const controller = orderController

        loadingOrders.value = true
        clearErrors()

        try {
            const response = await PatientFlowService.getOrders(orderQuery.value, controller.signal)
            orders.value = response.data
            ordersMeta.value = response.meta
        } catch (e: any) {
            if (e?.name === 'CanceledError' || e?.code === 'ERR_CANCELED') return
            error.value = 'Erreur lors du chargement des ordres'
        } finally {
            if (orderController === controller) {
                loadingOrders.value = false
            }
        }
    }

    async function openVisit(payload: OpenVisitPayload) {
        clearErrors()

        try {
            const visit = await PatientFlowService.openVisit(payload)
            await fetchVisits({ page: 1 })
            return visit
        } catch (e: any) {
            if (e?.status === 422) validationErrors.value = e.errors
            else error.value = "Erreur lors de l'ouverture de la visite"
            throw e
        }
    }

    async function closeVisit(id: number) {
        const updated = await PatientFlowService.closeVisit(id)
        const idx = visits.value.findIndex((v) => v.id === id)
        if (idx !== -1) visits.value[idx] = updated
        return updated
    }

    async function cancelVisit(id: number) {
        const updated = await PatientFlowService.cancelVisit(id)
        const idx = visits.value.findIndex((v) => v.id === id)
        if (idx !== -1) visits.value[idx] = updated
        return updated
    }

    async function createOrder(payload: CreateOrderPayload) {
        clearErrors()

        try {
            const order = await PatientFlowService.createOrder(payload)
            await fetchOrders({ page: 1, visit_id: payload.visit_id })
            return order
        } catch (e: any) {
            if (e?.status === 422) validationErrors.value = e.errors
            else error.value = "Erreur lors de la création de l'ordre"
            throw e
        }
    }

    async function fetchPatientContext(patientId: number) {
        loadingContext.value = true
        clearErrors()

        try {
            const context = await PatientFlowService.getContext(patientId)
            patientContext.value = context
            return context
        } catch (e: any) {
            error.value = 'Erreur lors du chargement du contexte patient'
            throw e
        } finally {
            loadingContext.value = false
        }
    }

    function resetPatientContext() {
        patientContext.value = null
    }

    return {
        visits,
        orders,
        loadingVisits,
        loadingOrders,
        error,
        validationErrors,
        visitsMeta,
        visitStats,
        ordersMeta,
        visitQuery,
        orderQuery,
        patientContext,
        loadingContext,
        fetchVisits,
        fetchOrders,
        openVisit,
        closeVisit,
        cancelVisit,
        createOrder,
        fetchPatientContext,
        resetPatientContext,
    }
}