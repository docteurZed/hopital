<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { Button } from '@/components'
import { ChevronLeft } from 'lucide-vue-next'
import { AdminWrapper } from '../components'
import { usePrestations } from '@/composables'
import { PrestationFormWizard } from './components'
import { useAuthStore } from '@/stores'
import { PermissionEnum } from '@/types'

const auth = useAuthStore()
const router = useRouter()
const {
    createPrestation,
    validationErrors
} = usePrestations()

const submitting = ref(false)

async function submit(payload: any) {
    if (submitting.value) return

    submitting.value = true

    try {
        await createPrestation(payload)
        toast.success('Prestation créée avec succès.')
        router.push({ name: 'admin.prestations' })
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}
</script>

<template>
    <AdminWrapper title="Ajouter une prestation">
        <template #actions>
            <Button variant="outline" class="gap-2"
            v-if="auth.can(PermissionEnum.VIEW_PRESTATIONS)"
            @click="router.push({ name: 'admin.prestations' })">
                <ChevronLeft class="w-4 h-4" /> Retour a la liste
            </Button>
        </template>

        <PrestationFormWizard mode="create" :validation-errors="validationErrors" :submitting="submitting"
            @submit="submit" />
    </AdminWrapper>
</template>
