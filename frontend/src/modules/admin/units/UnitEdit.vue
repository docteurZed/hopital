<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { Button } from '@/components'
import { ChevronLeft } from 'lucide-vue-next'
import { AdminWrapper } from '../components'
import { useUnits } from '@/composables'
import { UnitFormWizard } from './components'
import { UnitsService } from '@/services'
import { useAuthStore } from '@/stores'
import { PermissionEnum } from '@/types'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const {
    updateUnit,
    validationErrors
} = useUnits()

const unitId = Number(route.params.id)
const unit = ref<any | null>(null)
const submitting = ref(false)
const loading = ref(false)

async function loadUnit() {
    loading.value = true
    try {
        const data = await UnitsService.getById(unitId)
        
        unit.value = data
    } catch {
        toast.error('Impossible de charger cette unité.')
        router.push({ name: 'admin.units' })
    } finally {
        loading.value = false
    }
}

onMounted(loadUnit)

async function submit(payload: any) {
    if (submitting.value) return

    submitting.value = true

    try {
        await updateUnit(unitId, payload)
        toast.success('Unité mise à jour avec succès.')
        router.push({ name: 'admin.units' })
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}
</script>

<template>
    <AdminWrapper title="Modifier une unité">
        <template #actions>
            <Button v-if="auth.can(PermissionEnum.VIEW_USERS)" variant="outline" class="gap-2" @click="router.push({ name: 'admin.units' })">
                <ChevronLeft class="w-4 h-4" /> Retour a la liste
            </Button>
        </template>

        <div v-if="loading" class="rounded-xl border p-6 text-sm text-muted-foreground">
            Chargement...
        </div>

        <UnitFormWizard v-else mode="edit" :validation-errors="validationErrors" :initial-values="unit"
            :submitting="submitting" @submit="submit" />
    </AdminWrapper>
</template>
