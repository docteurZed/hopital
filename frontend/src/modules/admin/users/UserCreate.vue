<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { Button } from '@/components'
import { ChevronLeft } from 'lucide-vue-next'
import { AdminWrapper } from '../components'
import { UserFormWizard } from './components'
import { useUserEditorData, useUsers } from '@/composables'
import { useAuthStore } from '@/stores'
import { PermissionEnum } from '@/types'

const auth = useAuthStore()
const router = useRouter()
const { createUser, validationErrors } = useUsers()
const { roles, permissions, unitOptions, loadDependencies, loading } = useUserEditorData()
const submitting = ref(false)

async function loadData() {
    await loadDependencies()
}

onMounted(loadData)

async function submit(payload: any) {
    if (submitting.value) return

    submitting.value = true

    try {
        await createUser(payload)
        toast.success('Membre du personnel cree avec succes.')
        router.push({ name: 'admin.users' })
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}
</script>

<template>
    <AdminWrapper title="Ajouter un personnel">
        <template #actions>
            <Button v-if="auth.can(PermissionEnum.VIEW_USERS)" variant="outline" class="gap-2" @click="router.push({ name: 'admin.users' })">
                <ChevronLeft class="w-4 h-4" /> Retour à la liste
            </Button>
        </template>

        <div v-if="loading" class="rounded-xl border p-6 text-sm text-muted-foreground text-center">Chargement...</div>

        <UserFormWizard v-else mode="create" :roles="roles" :permissions="permissions" :unit-options="unitOptions"
            :validation-errors="validationErrors" :submitting="submitting" @submit="submit" />
    </AdminWrapper>
</template>
