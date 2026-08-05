<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { AdminWrapper } from '../components'
import { PatientFormWizard } from './components'
import { usePatients } from '@/composables'
import { toast } from 'vue-sonner'
import type { PatientDto } from '@/types'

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
        <PatientFormWizard mode="create" :submitting="submitting" :validation-errors="validationErrors"
            @submit="handleSubmit" />
    </AdminWrapper>
</template>