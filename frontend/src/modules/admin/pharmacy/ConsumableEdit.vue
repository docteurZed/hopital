<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { toast } from 'vue-sonner'
import { Button, Spinner } from '@/components'
import { ChevronLeft } from 'lucide-vue-next'
import { AdminWrapper } from '../components'
import { ConsumablesService } from '@/services'
import { ConsumableFormWizard } from './components'
import type { ConsumableDto, ConsumableRecord } from '@/types'

const router = useRouter()
const route = useRoute()
const consumable = ref<ConsumableRecord | null>(null)
const loading = ref(true)
const submitting = ref(false)
const validationErrors = ref<Record<string, string[]>>({})

async function loadConsumable() {
    try {
        const id = Number(route.params.id)
        const data = await ConsumablesService.getById(id)
        consumable.value = data
    } catch (error: any) {
        toast.error(error?.message ?? 'Impossible de charger ce consommable.')
        router.push({ name: 'admin.consumables' })
    } finally {
        loading.value = false
    }
}

async function submit(payload: ConsumableDto) {
    if (submitting.value || !consumable.value) return
    submitting.value = true
    validationErrors.value = {}
    try {
        await ConsumablesService.update(consumable.value.id, payload)
        toast.success('Consommable mis à jour avec succès.')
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

onMounted(() => loadConsumable())
</script>

<template>
    <AdminWrapper title="Modifier un consommable">
        <template #actions>
            <Button
                variant="outline"
                class="gap-2"
                @click="router.push({ name: 'admin.consumables' })"
            >
                <ChevronLeft class="w-4 h-4" /> Retour à la liste
            </Button>
        </template>
        <div v-if="loading" class="flex items-center justify-center min-h-[400px]">
            <Spinner class="w-6 h-6" />
        </div>
        <ConsumableFormWizard
            v-else
            mode="edit"
            :initial-values="consumable"
            :validation-errors="validationErrors"
            :submitting="submitting"
            @submit="submit"
        />
    </AdminWrapper>
</template>
