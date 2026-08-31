<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { Button } from '@/components'
import { ChevronLeft, Pencil, Mail, Phone, IdCard, MapPin, CalendarDays, ShieldCheck, Building2, Star } from 'lucide-vue-next'
import RoleBadge from '@/components/role/RoleBadge.vue'
import { AdminWrapper } from '../components'
import { getPermissionLabel, getResponsibilityLabel } from '@/composables/admin/useRoles'
import { UsersService } from '@/services'
import { formatDate } from '@/lib/utils'
import { useAuthStore } from '@/stores'
import { PermissionEnum } from '@/types'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const userId = Number(route.params.id)

const user = ref<any | null>(null)
const loading = ref(false)

async function loadUser() {
    loading.value = true
    try {
        user.value = await UsersService.getById(userId)
    } catch {
        toast.error('Impossible de charger ce profil.')
        router.push({ name: 'admin.users' })
    } finally {
        loading.value = false
    }
}

onMounted(loadUser)
</script>

<template>
    <AdminWrapper title="Dossier Utilisateur">
        <template #actions>
            <Button v-if="auth.can(PermissionEnum.VIEW_USERS)" variant="outline" class="gap-2" @click="router.push({ name: 'admin.users' })">
                <ChevronLeft class="w-4 h-4" /> Retour à la liste
            </Button>
            <Button v-if="user && auth.can(PermissionEnum.UPDATE_USERS)" class="gap-2 bg-teal-600 hover:bg-primary text-white"
                @click="router.push({ name: 'admin.users.edit', params: { id: user.id } })">
                <Pencil class="w-4 h-4" /> Modifier
            </Button>
        </template>

        <div v-if="loading" class="rounded-xl border p-6 text-sm text-muted-foreground">Chargement...</div>

        <template v-else-if="user">
            <div class="relative overflow-hidden rounded-2xl border bg-card mb-5">
                <div class="h-16 bg-gradient-to-r from-primary/40 via-transparent to-primary/40"></div>
                <div class="px-6 pb-6 -mt-8">
                    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                        <div class="flex items-end gap-4">
                            <div class="w-16 h-16 rounded-full bg-background shadow-sm border flex items-center justify-center text-lg font-bold text-primary uppercase shrink-0">
                                {{ user.initials }}
                            </div>
                            <div class="pb-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h2 class="text-xl font-bold capitalize">{{ user.full_name || 'Utilisateur' }}</h2>
                                    <span class="w-1.5 h-1.5 rounded-full"
                                        :class="user.is_active ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                                    <span class="text-xs font-medium"
                                        :class="user.is_active ? 'text-emerald-700' : 'text-rose-700'">
                                        {{ user.is_active ? 'Actif' : 'Inactif' }}
                                    </span>
                                </div>
                                <p class="text-sm text-muted-foreground">
                                    {{ user.matricule ? `Matricule ${user.matricule}` : 'Matricule non attribué' }}
                                </p>
                            </div>
                        </div>
                        <div>
                            <RoleBadge :role="user.role" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <div class="lg:col-span-1 space-y-4">
                    <div class="rounded-2xl border bg-card p-4">
                        <p class="text-xs font-semibold text-muted-foreground uppercase tracking-wide mb-3">Contact</p>
                        <div class="space-y-3">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-background text-primary flex items-center justify-center shrink-0">
                                    <Mail class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs text-muted-foreground">Email</p>
                                    <p class="text-sm font-medium truncate">{{ user.email }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-background text-primary flex items-center justify-center shrink-0">
                                    <Phone class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs text-muted-foreground">Téléphone</p>
                                    <p class="text-sm font-medium">{{ user.phone || 'Non renseigné' }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-background text-primary flex items-center justify-center shrink-0">
                                    <MapPin class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs text-muted-foreground">Adresse</p>
                                    <p class="text-sm font-medium">{{ user.address || 'Non renseignée' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border bg-card p-4">
                        <p class="text-xs font-semibold text-muted-foreground uppercase tracking-wide mb-3">Informations</p>
                        <div class="space-y-3">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-background flex items-center justify-center shrink-0">
                                    <CalendarDays class="w-4 h-4 text-muted-foreground" />
                                </div>
                                <div>
                                    <p class="text-xs text-muted-foreground">Date de naissance</p>
                                    <p class="text-sm font-medium">{{ user.birth_date ? formatDate(user.birth_date) : 'Non renseignée' }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-background flex items-center justify-center shrink-0">
                                    <IdCard class="w-4 h-4 text-muted-foreground" />
                                </div>
                                <div>
                                    <p class="text-xs text-muted-foreground">Spécialité</p>
                                    <p class="text-sm font-medium">{{ user.specialty || 'Non renseignée' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-2 space-y-4">
                    <div class="rounded-2xl border bg-card p-5">
                        <div class="flex items-center gap-2 mb-3">
                            <Building2 class="w-4 h-4 text-primary" />
                            <p class="text-sm font-semibold">Unités affectées</p>
                        </div>
                        <div v-if="user.units?.length" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div v-for="unit in user.units" :key="unit.id"
                                class="flex items-center justify-between rounded-xl border p-3"
                                :class="unit?.is_primary ? 'border-teal-200 bg-teal-50/50' : ''">
                                <div class="flex items-center gap-2 min-w-0">
                                    <Star v-if="unit?.is_primary" class="w-3.5 h-3.5 text-teal-600 fill-teal-600 shrink-0" />
                                    <span class="text-sm font-medium truncate">{{ unit.name }}</span>
                                </div>
                                <span class="text-xs text-muted-foreground shrink-0 ml-2 italic">
                                    {{ getResponsibilityLabel(unit?.responsibility) }}
                                </span>
                            </div>
                        </div>
                        <p v-else class="text-sm text-muted-foreground">Aucune unité affectée.</p>
                    </div>

                    <div class="rounded-2xl border bg-card p-5">
                        <div class="flex items-center gap-2 mb-3">
                            <ShieldCheck class="w-4 h-4 text-primary" />
                            <p class="text-sm font-semibold">Permissions</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span v-if="user.permissions?.length" v-for="perm in user.permissions" :key="perm"
                                class="px-1.5 py-1 text-[9px] rounded-full border bg-muted/40 font-medium">
                                {{ getPermissionLabel(perm) }}
                            </span>
                            <p v-else class="text-sm text-muted-foreground">Aucune permission attribuée.</p>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </AdminWrapper>
</template>