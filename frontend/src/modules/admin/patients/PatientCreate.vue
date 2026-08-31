<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { AdminWrapper } from '../components'
import { PatientFormWizard } from './components'
import { usePatients } from '@/composables'
import { toast } from 'vue-sonner'
import type { PatientDto } from '@/types'
import { Button } from '@/components'
import { ChevronLeft } from 'lucide-vue-next'
import { useAuthStore } from '@/stores'
import { PermissionEnum } from '@/types'

const auth = useAuthStore()
const router = useRouter()
const { createPatient, validationErrors } = usePatients()
const submitting = ref(false)

async function handleSubmit(payload: PatientDto) {
    submitting.value = true

    try {
        const patient = await createPatient(payload)
        toast.success('Patient créé avec succès.')
        router.push({ name: 'admin.patients.view', params: { id: patient.id } })
    } catch(e) {
        toast.error('Une erreur est survenue.')
        console.log(e)
    } finally {
        submitting.value = false
    }
}
</script>

<template>
    <AdminWrapper title="Nouveau patient" :back="{ name: 'admin.patients' }">
        <template #actions>
            <Button v-if="auth.can(PermissionEnum.VIEW_PATIENTS)" variant="outline" class="gap-2" @click="router.push({ name: 'admin.patients' })">
                <ChevronLeft class="w-4 h-4" /> Retour a la liste
            </Button>
        </template>

        <PatientFormWizard mode="create" :submitting="submitting" :validation-errors="validationErrors"
            @submit="handleSubmit" />
    </AdminWrapper>
</template>