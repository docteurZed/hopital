<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { AdminWrapper } from '../components'
import { PatientFormWizard } from './components'
import { usePatients } from '@/composables'
import { PatientsService } from '@/services'
import { toast } from 'vue-sonner'
import type { Patients, PatientDto } from '@/types'
import { Button } from '@/components'
import { ChevronLeft } from 'lucide-vue-next'
import { useAuthStore } from '@/stores'
import { PermissionEnum } from '@/types'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const { updatePatient, validationErrors } = usePatients()

const patient = ref<Patients | null>(null)
const loading = ref(true)
const submitting = ref(false)

async function loadPatient() {
    loading.value = true
    try {
        patient.value = await PatientsService.getById(Number(route.params.id))
    } catch {
        toast.error('Patient introuvable.')
        router.push({ name: 'admin.patients' })
    } finally {
        loading.value = false
    }
}

async function handleSubmit(payload: PatientDto) {
    if (!patient.value) return

    submitting.value = true

    try {
        await updatePatient(patient.value.id, payload)
        toast.success('Patient mis à jour avec succès.')
        router.push({ name: 'admin.patients.view', params: { id: patient.value.id } })
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}

onMounted(loadPatient)
</script>

<template>
    <AdminWrapper title="Modifier le patient" :back="{ name: 'admin.patients' }">
        <template #actions>
            <Button v-if="auth.can(PermissionEnum.VIEW_PATIENTS)" variant="outline" class="gap-2" @click="router.push({ name: 'admin.patients' })">
                <ChevronLeft class="w-4 h-4" /> Retour à la liste
            </Button>
        </template>

        <div v-if="loading" class="text-center py-12 text-muted-foreground">Chargement...</div>
        <PatientFormWizard v-else mode="edit" :submitting="submitting" :validation-errors="validationErrors"
            :initial-values="patient" @submit="handleSubmit" />
    </AdminWrapper>
</template>