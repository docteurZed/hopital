<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { Button } from '@/components'
import { ChevronLeft } from 'lucide-vue-next'
import { AdminWrapper } from '../components'
import { usePrestations } from '@/composables'
import { PrestationFormWizard } from './components'
import { PrestationsService } from '@/services'

const route = useRoute()
const router = useRouter()

const {
    updatePrestation,
    validationErrors,
} = usePrestations()

const prestationId = Number(route.params.id)
const prestation = ref<any | null>(null)
const submitting = ref(false)
const loading = ref(true)

async function loadPrestation() {
    loading.value = true

    if (!Number.isInteger(prestationId) || prestationId <= 0) {
        toast.error('Prestation introuvable.')
        router.push({ name: 'admin.prestations' })
        return
    }

    try {
        const data = await PrestationsService.getById(prestationId)

        prestation.value = data
    } catch {
        toast.error('Impossible de charger cette prestation.')
        router.push({ name: 'admin.prestations' })
    } finally {
        loading.value = false
    }
}

onMounted(loadPrestation)

async function submit(payload: any) {
    if (submitting.value) return

    submitting.value = true

    try {
        await updatePrestation(prestationId, payload)
        toast.success('Prestation mise à jour avec succès.')
        router.push({ name: 'admin.prestations' })
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}
</script>

<template>
    <AdminWrapper title="Modifier une prestation">
        <template #actions>
            <Button variant="outline" class="gap-2" @click="router.push({ name: 'admin.prestations' })">
                <ChevronLeft class="w-4 h-4" /> Retour a la liste
            </Button>
        </template>

        <div v-if="loading" class="rounded-xl border p-6 text-sm text-muted-foreground">Chargement...</div>

        <PrestationFormWizard v-else-if="prestation" mode="edit" :validation-errors="validationErrors" :initial-values="prestation"
            :submitting="submitting" @submit="submit" />
    </AdminWrapper>
</template>
