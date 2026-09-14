<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { Button } from '@/components'
import { ChevronLeft } from 'lucide-vue-next'
import { AdminWrapper } from '../components'
import { ConsumablesService } from '@/services'
import { ConsumableFormWizard } from './components'
import type { ConsumableDto } from '@/types'

const router = useRouter()
const submitting = ref(false)
const validationErrors = ref<Record<string, string[]>>({})

async function submit(payload: ConsumableDto) {
    if (submitting.value) return
    submitting.value = true
    validationErrors.value = {}
    try {
        await ConsumablesService.create(payload)
        toast.success('Consommable créé avec succès.')
        router.push({ name: 'admin.consumables' })
    } catch (error: any) {
        if (error?.errors) {
            validationErrors.value = error.errors
        } else {
            toast.error(error?.message ?? 'Une erreur est survenue.')
        }
    } finally {
        submitting.value = false
    }
}
</script>

<template>
    <AdminWrapper title="Ajouter un consommable">
        <template #actions>
            <Button
                variant="outline"
                class="gap-2"
                @click="router.push({ name: 'admin.consumables' })"
            >
                <ChevronLeft class="w-4 h-4" /> Retour à la liste
            </Button>
        </template>
        <ConsumableFormWizard
            mode="create"
            :validation-errors="validationErrors"
            :submitting="submitting"
            @submit="submit"
        />
    </AdminWrapper>
</template>
