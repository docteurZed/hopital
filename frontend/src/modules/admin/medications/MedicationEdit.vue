<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { Button } from '@/components'
import { ChevronLeft } from 'lucide-vue-next'
import { AdminWrapper } from '../components'
import { useMedications } from '@/composables'
import { MedicationFormWizard } from './components'
import { MedicationsService } from '@/services'
import type { Medications, MedicationDto } from '@/types'

const route = useRoute(); const router = useRouter(); const medicationId = Number(route.params.id)
const { updateMedication, validationErrors } = useMedications()
const medication = ref<Medications | null>(null); const loading = ref(true); const submitting = ref(false)
async function load() { try { medication.value = await MedicationsService.getById(medicationId) } catch { toast.error('Impossible de charger ce médicament.'); router.push({ name: 'admin.medications' }) } finally { loading.value = false } }
async function submit(payload: MedicationDto) { if (submitting.value) return; submitting.value = true; try { await updateMedication(medicationId, payload); toast.success('Médicament mis à jour avec succès.'); router.push({ name: 'admin.medications' }) } catch { toast.error('Une erreur est survenue.') } finally { submitting.value = false } }
onMounted(load)
</script>

<template>
	<AdminWrapper title="Modifier un médicament">
		<template #actions><Button variant="outline" class="gap-2" @click="router.push({ name: 'admin.medications' })"><ChevronLeft class="w-4 h-4" /> Retour à la liste</Button></template>
		<div v-if="loading" class="rounded-xl border p-6 text-sm text-muted-foreground">Chargement...</div>
		<MedicationFormWizard v-else mode="edit" :initial-values="medication" :validation-errors="validationErrors" :submitting="submitting" @submit="submit" />
	</AdminWrapper>
</template>
