import { ref } from 'vue'
import type { OpenVisitPayload, PaginationMeta, PatientContext, VisitDto, VisitListQuery, Visits } from '@/types'
import { VisitsService } from '@/services'
import { toast } from 'vue-sonner'

export function useVisits() {
	const visits = ref<Visits[]>([])
	const loadingVisits = ref(false)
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
	const patientContext = ref<PatientContext | null>(null)
	const loadingContext = ref(false)
	const visitQuery = ref<VisitListQuery>({
		page: 1,
		per_page: 10,
		search: '',
		status: '',
		date: '',
		patient_id: null,
		unit_id: null,
	})
	let activeController: AbortController | null = null

	function clearErrors() {
		error.value = null
		validationErrors.value = {}
	}

	async function fetchVisits(params: Partial<VisitListQuery> = {}) {
		visitQuery.value = {
			...visitQuery.value,
			...params,
		}

		activeController?.abort()
		activeController = new AbortController()
		const controller = activeController

		loadingVisits.value = true
		clearErrors()

		try {
			const response = await VisitsService.getAll(visitQuery.value, controller.signal)
			visits.value = response.data
			visitsMeta.value = response.meta
			visitStats.value = response.extra?.stats ?? visitStats.value
		} catch (e: any) {
			if (e?.name === 'CanceledError' || e?.code === 'ERR_CANCELED') return
			error.value = 'Erreur lors du chargement des visites'
		} finally {
			if (activeController === controller) loadingVisits.value = false
		}
	}

	async function fetchVisit(id: number): Promise<Visits> {
		clearErrors()

		try {
			return await VisitsService.getById(id)
		} catch (e: any) {
			error.value = 'Erreur lors du chargement de la visite'
			throw e
		}
	}

	async function fetchPatientContext(patientId: number) {
		loadingContext.value = true
		clearErrors()

		try {
			const context = await VisitsService.getPatientContext(patientId)
			patientContext.value = context
			return context
		} catch (e: any) {
			error.value = 'Erreur lors du chargement du contexte patient'
			throw e
		} finally {
			loadingContext.value = false
		}
	}

	async function createVisit(payload: OpenVisitPayload) {
		clearErrors()

		try {
			return await VisitsService.create(payload)
		} catch (e: any) {
			if (e?.status === 422) validationErrors.value = e.errors
			else error.value = "Erreur lors de l'ouverture de la visite"
			throw e
		}
	}

	// async function updateVisit(id: number, payload: Partial<VisitDto>) {
	// 	clearErrors()

	// 	try {
	// 		const updated = await VisitsService.update(id, payload)
	// 		const index = visits.value.findIndex((visit) => visit.id === id)
	// 		if (index !== -1) visits.value[index] = updated
	// 		return updated
	// 	} catch (e: any) {
	// 		if (e?.status === 422) {
	// 			validationErrors.value = e.errors
	// 		} else {
	// 			error.value = 'Erreur lors de la mise à jour de la visite'
	// 		}
	// 		throw e
	// 	}
	// }

	async function closeVisit(id: number) {
		clearErrors()

		try {
			const updated = await VisitsService.close(id)
			const index = visits.value.findIndex((visit) => visit.id === id)
			if (index !== -1) visits.value[index] = updated
			toast.success('Visite clôturée.')
			return updated
		} catch (e: any) {
			const message = e?.message ?? 'Erreur lors de la clôture de la visite'
			error.value = message
			toast.error(message)
		}
	}

	async function cancelVisit(id: number) {
		clearErrors()

		try {
			const updated = await VisitsService.cancel(id)
			const index = visits.value.findIndex((visit) => visit.id === id)
			if (index !== -1) visits.value[index] = updated
			toast.success('Visite annulée.')
			return updated
		} catch (e: any) {
			const message = e?.message ?? "Erreur lors de l'annulation de la visite"
			error.value = message
			toast.error(message)
		}
	}

	return {
		visits,
		loadingVisits,
		error,
		validationErrors,
		visitsMeta,
		visitStats,
		patientContext,
		loadingContext,
		visitQuery,
		fetchVisits,
		fetchVisit,
		fetchPatientContext,
		createVisit,
		// updateVisit,
		closeVisit,
		cancelVisit,
	}
}
