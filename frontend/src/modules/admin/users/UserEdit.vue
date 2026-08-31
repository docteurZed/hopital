<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { Button } from '@/components'
import { ChevronLeft } from 'lucide-vue-next'
import { AdminWrapper } from '../components'
import { UserFormWizard } from './components'
import { useUserEditorData, useUsers } from '@/composables'
import { UsersService } from '@/services'
import { useAuthStore } from '@/stores'
import { PermissionEnum } from '@/types'

const route = useRoute()
const auth = useAuthStore()
const router = useRouter()
const userId = Number(route.params.id)

const user = ref<any | null>(null)
const loadingUser = ref(false)
const submitting = ref(false)

const { updateUser, validationErrors } = useUsers()
const { roles, permissions, unitOptions, loadDependencies, loading } = useUserEditorData()

async function loadData() {
    loadingUser.value = true
    try {
        const [userData] = await Promise.all([
            UsersService.getById(userId),
            loadDependencies(),
        ])

        user.value = userData
    } catch {
        toast.error('Impossible de charger ce profil.')
        router.push({ name: 'admin.users' })
    } finally {
        loadingUser.value = false
    }
}

onMounted(loadData)

async function submit(payload: any) {
    if (submitting.value) return

    submitting.value = true

    try {
        await updateUser(userId, payload)
        toast.success('Profil mis a jour avec succes.')
        router.push({ name: 'admin.users.view', params: { id: userId } })
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}
</script>

<template>
    <AdminWrapper title="Modifier un personnel">
        <template #actions>
            <Button v-if="auth.can(PermissionEnum.VIEW_USERS)" variant="outline" class="gap-2" @click="router.push({ name: 'admin.users' })">
                <ChevronLeft class="w-4 h-4" /> Retour à la liste
            </Button>
        </template>

        <div v-if="loading || loadingUser" class="rounded-xl border p-6 text-sm text-muted-foreground">Chargement...</div>

        <UserFormWizard
            v-else-if="user"
            mode="edit"
            :roles="roles"
            :permissions="permissions"
            :unit-options="unitOptions"
            :initial-values="user"
            :validation-errors="validationErrors"
            :submitting="submitting"
            @submit="submit"
        />
    </AdminWrapper>
</template>
