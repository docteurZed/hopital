<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { Button } from '@/components'
import { ChevronLeft } from 'lucide-vue-next'
import { AdminWrapper } from '../components'
import { useMedications } from '@/composables'
import { MedicationFormWizard } from './components'
import type { MedicationDto } from '@/types'

const router = useRouter()
const { createMedication, validationErrors } = useMedications()
const submitting = ref(false)

async function submit(payload: MedicationDto) {
	if (submitting.value) return
	submitting.value = true
	try {
		await createMedication(payload)
		toast.success('Médicament créé avec succès.')
		router.push({ name: 'admin.medications' })
	} catch(error) {
        console.error(error)
		toast.error('Une erreur est survenue.')
	} finally { submitting.value = false }
}
</script>

<template>
	<AdminWrapper title="Ajouter un médicament">
		<template #actions><Button variant="outline" class="gap-2" @click="router.push({ name: 'admin.medications' })"><ChevronLeft class="w-4 h-4" /> Retour à la liste</Button></template>
		<MedicationFormWizard mode="create" :validation-errors="validationErrors" :submitting="submitting" @submit="submit" />
	</AdminWrapper>
</template>
