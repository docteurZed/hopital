<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import {
    Button,
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    Switch,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components'
import { AdminListToolbar, AdminServerPagination, AdminWrapper } from '../components'
import {
    Eye,
    Pencil,
    Search,
    Stethoscope,
    Trash,
    User,
    UserCheck,
    UserX,
} from 'lucide-vue-next'
import { useRouter } from 'vue-router'
import { useUsers } from '@/composables'
import { PermissionEnum, type Users as UserType } from '@/types'
import { useAuthStore } from '@/stores'
import RoleBadge from '@/components/role/RoleBadge.vue'
import { toast } from 'vue-sonner'

const router = useRouter()
const authStore = useAuthStore()
const {
    users,
    loading,
    error,
    fetchUsers,
    deleteUser,
    toggleUserStatus,
    meta,
    stats,
    query
} = useUsers()
const currentUserId = computed(() => Number(authStore.user?.id ?? 0))

const columns = [
    { key: 'name', label: 'Personnel', sortable: true },
    { key: 'matricule', label: 'Matricule', sortable: true },
    { key: 'role', label: 'Role', sortable: true },
    { key: 'phone', label: 'Telephone', sortable: false },
    { key: 'is_active', label: 'Statut', sortable: true },
    { key: 'actions', label: 'Actions', sortable: false },
] as const

const tableSearch = ref('')

onMounted(async () => {
    // Attendre que l'utilisateur soit chargé si ce n'est pas déjà fait
    if (authStore.loadingUser) {
        await authStore.loadUser()
    }

    tableSearch.value = query.value.search ?? ''
    await fetchUsers()
})

function submitSearch() {
    const normalizedSearch = tableSearch.value.trim()

    fetchUsers({
        search: normalizedSearch,
        page: 1,
    })
}

function onSearchInput(value: string) {
    tableSearch.value = value

    if (value.trim() !== '') return

    fetchUsers({
        search: '',
        page: 1,
    })
}

function openAdd() {
    router.push({ name: 'admin.users.create' })
}

function openView(user: UserType) {
    router.push({ name: 'admin.users.view', params: { id: user.id } })
}

function openEdit(user: UserType) {
    router.push({ name: 'admin.users.edit', params: { id: user.id } })
}

const deleteDialogOpen = ref(false)
const userToDelete = ref<UserType | null>(null)
const deleting = ref(false)
const statusDialogOpen = ref(false)
const userToToggle = ref<UserType | null>(null)
const togglingStatus = ref(false)

function openDelete(user: UserType) {
    if (isCurrentUser(user)) {
        toast.error('Vous ne pouvez pas supprimer votre propre compte.')
        return
    }

    userToDelete.value = user
    deleteDialogOpen.value = true
}

async function confirmDelete() {
    deleting.value = true

    try {
        if (userToDelete.value) {
            await deleteUser(userToDelete.value.id)
            toast.success('Utilisateur supprime.')
        }

        deleteDialogOpen.value = false
        userToDelete.value = null
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        deleting.value = false
    }
}

function openToggleStatus(user: UserType) {
    if (isCurrentUser(user)) {
        toast.error('Vous ne pouvez pas modifier votre propre statut actif.')
        return
    }

    userToToggle.value = user
    statusDialogOpen.value = true
}

function isCurrentUser(user: UserType | null | undefined) {
    const rowId = Number(user?.id ?? 0)
    return rowId > 0 && rowId === currentUserId.value
}

async function confirmToggleStatus() {
    if (!userToToggle.value) return

    togglingStatus.value = true

    try {
        const nextState = !userToToggle.value.is_active
        await toggleUserStatus(userToToggle.value.id, nextState)
        toast.success(nextState ? 'Utilisateur activé.' : 'Utilisateur désactivé.')
        statusDialogOpen.value = false
        userToToggle.value = null
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        togglingStatus.value = false
    }
}
</script>

<template>
    <AdminWrapper title="Personnel">
        <template #actions>
            <AdminListToolbar :search="tableSearch" placeholder="Nom, matricule, email..."
                action-label="Ajouter un personnel" @update:search="onSearchInput" @search="submitSearch"
                @action="openAdd" />
        </template>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1">
                    <User class="w-4 h-4 text-slate-500" />
                </div>
                <p class="text-2xl font-bold leading-none">{{ stats.total }}</p>
                <p class="text-xs text-muted-foreground">Total</p>
            </div>

            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950 flex items-center justify-center mb-1">
                    <UserCheck class="w-4 h-4 text-emerald-600" />
                </div>
                <p class="text-2xl font-bold leading-none text-emerald-600">{{ stats.active }}</p>
                <p class="text-xs text-muted-foreground">Actifs</p>
            </div>

            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-950 flex items-center justify-center mb-1">
                    <UserX class="w-4 h-4 text-rose-500" />
                </div>
                <p class="text-2xl font-bold leading-none text-rose-500">{{ stats.inactive }}</p>
                <p class="text-xs text-muted-foreground">Inactifs</p>
            </div>

            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1">
                <div class="w-8 h-8 rounded-lg bg-teal-50 dark:bg-teal-950 flex items-center justify-center mb-1">
                    <Stethoscope class="w-4 h-4 text-teal-600" />
                </div>
                <p class="text-2xl font-bold leading-none text-teal-600">{{ stats.clinical }}</p>
                <p class="text-xs text-muted-foreground">Clinique</p>
            </div>
        </div>

        <div class="rounded-2xl border overflow-hidden shadow-sm">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/20 hover:bg-muted/20 border-b">
                        <TableHead v-for="col in columns" :key="col.key"
                            class="select-none text-xs font-semibold uppercase tracking-widest text-muted-foreground py-3"
                            >
                            <div class="flex items-center gap-1.5">
                                {{ col.label }}
                            </div>
                        </TableHead>
                    </TableRow>
                </TableHeader>

                <TableBody>
                    <template v-if="loading">
                        <TableRow v-for="i in Number(meta.per_page || 10)" :key="i"
                            class="animate-pulse border-b border-border/50">
                            <TableCell v-for="col in columns" :key="col.key">
                                <div class="h-4 bg-muted rounded-full"
                                    :style="{ width: Math.random() * 40 + 40 + '%' }" />
                            </TableCell>
                        </TableRow>
                    </template>

                    <template v-else>
                        <TableRow v-for="row in users" :key="row.id"
                            class="group border-b border-border/50 hover:bg-muted/10 transition-colors">
                            <TableCell class="py-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold shrink-0 bg-secondary/60 text-white">
                                        {{ row.initials }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-sm leading-tight truncate">{{ row.full_name }}</p>
                                        <p class="text-xs text-muted-foreground truncate">{{ row.email }}</p>
                                    </div>
                                </div>
                            </TableCell>

                            <TableCell>
                                <code
                                    class="text-xs bg-muted px-2 py-0.5 rounded font-mono text-muted-foreground font-bold">{{ row.matricule ?? '—' }}</code>
                            </TableCell>

                            <TableCell>
                                <RoleBadge :role="row.role" />
                            </TableCell>

                            <TableCell class="text-sm text-muted-foreground">{{ row.phone ?? '—' }}</TableCell>

                            <TableCell>
                                <div class="flex items-center gap-2">
                                    <Switch :model-value="row.is_active" :disabled="isCurrentUser(row)"
                                        class="data-[state=checked]:bg-emerald-600"
                                        @update:model-value="() => openToggleStatus(row)" />
                                    <span class="text-xs font-medium"
                                        :class="row.is_active ? 'text-emerald-600' : 'text-muted-foreground'">
                                        {{ row.is_active ? 'Actif' : 'Inactif' }}
                                    </span>
                                </div>
                            </TableCell>

                            <TableCell>
                                <div class="flex items-center gap-0.5">
                                    <Button variant="ghost" size="icon" class="h-8 w-8" @click="openView(row)"
                                        title="Voir le dossier">
                                        <Eye class="w-3.5 h-3.5" />
                                    </Button>
                                    <Button variant="ghost" size="icon" class="h-8 w-8" @click="openEdit(row)"
                                        title="Modifier">
                                        <Pencil class="w-3.5 h-3.5" />
                                    </Button>
                                    <Button v-if="authStore.can(PermissionEnum.DELETE_USERS)" variant="ghost"
                                        size="icon"
                                        class="h-8 w-8 text-destructive hover:text-destructive hover:bg-destructive/10 disabled:opacity-40 disabled:pointer-events-none"
                                        :disabled="isCurrentUser(row)" @click="openDelete(row)"
                                        :title="isCurrentUser(row) ? 'Action indisponible sur votre compte' : 'Supprimer'">
                                        <Trash class="w-3.5 h-3.5" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>

                        <TableRow v-if="users.length === 0">
                            <TableCell :colspan="columns.length" class="text-center py-4 text-muted-foreground">
                                <div class="flex flex-col items-center gap-2">
                                    <div class="w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center">
                                        <Search class="w-6 h-6 opacity-30" />
                                    </div>
                                    <p class="text-muted-foreground">Aucun résultat disponible</p>
                                </div>
                            </TableCell>
                        </TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :total="meta.total" :current-page="meta.current_page" :last-page="meta.last_page"
            :per-page="meta.per_page" @page-change="(page) => fetchUsers({ page })"
            @per-page-change="(perPage) => fetchUsers({ per_page: perPage, page: 1 })" />
    </AdminWrapper>

    <Dialog v-model:open="deleteDialogOpen">
        <DialogContent class="max-w-sm">
            <DialogHeader>
                <div class="w-14 h-14 rounded-2xl bg-destructive/10 flex items-center justify-center mb-3">
                    <Trash class="w-6 h-6 text-destructive" />
                </div>
                <DialogTitle class="text-base">Retirer ce membre du personnel ?</DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    Vous êtes sur le point de supprimer le profil de
                    <span class="font-semibold text-foreground">{{ userToDelete?.full_name }}</span>.
                    Cette action est <span class="text-destructive font-medium">irréversible</span>.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2 mt-2">
                <Button variant="outline" class="flex-1" @click="deleteDialogOpen = false">Annuler</Button>
                <Button variant="destructive" class="flex-1 gap-2" @click="confirmDelete" :disabled="deleting">
                    <span v-if="deleting"
                        class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" />
                    <Trash v-else class="w-4 h-4" />
                    {{ deleting ? 'Suppression...' : 'Supprimer' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <Dialog v-model:open="statusDialogOpen">
        <DialogContent class="max-w-sm">
            <DialogHeader>
                <DialogTitle class="text-base">
                    {{ userToToggle?.is_active ? 'Désactiver cet utilisateur ?' : 'Activer cet utilisateur ?' }}
                </DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    Vous êtes sur le point de
                    <span class="font-semibold text-foreground">{{ userToToggle?.is_active ? 'désactiver' : 'activer'
                        }}</span>
                    le profil de
                    <span class="font-semibold text-foreground">{{ userToToggle?.full_name }}</span>.
                    Confirmez-vous cette action ?
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2 mt-2">
                <Button variant="outline" class="flex-1" @click="statusDialogOpen = false">Annuler</Button>
                <Button class="flex-1 gap-2" @click="confirmToggleStatus" :disabled="togglingStatus">
                    <span v-if="togglingStatus"
                        class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" />
                    {{ togglingStatus ? 'Traitement...' : userToToggle?.is_active ? 'Désactiver' : 'Activer' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
