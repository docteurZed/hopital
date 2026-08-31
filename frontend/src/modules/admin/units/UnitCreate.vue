<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { Button } from '@/components'
import { ChevronLeft } from 'lucide-vue-next'
import { AdminWrapper } from '../components'
import { useUnits } from '@/composables'
import { UnitFormWizard } from './components'
import { useAuthStore } from '@/stores'
import { PermissionEnum } from '@/types'

const auth = useAuthStore()
const router = useRouter()
const {
    createUnit,
    validationErrors
} = useUnits()

const submitting = ref(false)

async function submit(payload: any) {
    if (submitting.value) return

    submitting.value = true

    try {
        await createUnit(payload)
        toast.success('Unité créée avec succès.')
        router.push({ name: 'admin.units' })
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}
</script>

<template>
    <AdminWrapper title="Ajouter une unité">
        <template #actions>
            <Button v-if="auth.can(PermissionEnum.VIEW_USERS)" variant="outline" class="gap-2" @click="router.push({ name: 'admin.units' })">
                <ChevronLeft class="w-4 h-4" /> Retour a la liste
            </Button>
        </template>

        <UnitFormWizard mode="create" :validation-errors="validationErrors" :submitting="submitting"
            @submit="submit" />
    </AdminWrapper>
</template>
