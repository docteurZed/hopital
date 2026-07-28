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

const route = useRoute()
const router = useRouter()
const userId = Number(route.params.id)

const user = ref<any | null>(null)
const loading = ref(false)

const fullName = computed(() => {
    if (!user.value) return ''
    return [user.value.title, user.value.first_name, user.value.last_name].filter(Boolean).join(' ')
})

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
            <Button variant="outline" class="gap-2" @click="router.push({ name: 'admin.users' })">
                <ChevronLeft class="w-4 h-4" /> Retour a la liste
            </Button>
            <Button v-if="user" class="gap-2 bg-teal-600 hover:bg-teal-700 text-white"
                @click="router.push({ name: 'admin.users.edit', params: { id: user.id } })">
                <Pencil class="w-4 h-4" /> Modifier
            </Button>
        </template>

        <div v-if="loading" class="rounded-xl border p-6 text-sm text-muted-foreground">Chargement...</div>

        <template v-else-if="user">
            <div class="rounded-2xl border bg-card p-6 mb-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-bold capitalize">{{ fullName || 'Utilisateur' }}</h2>
                        <p class="text-sm text-muted-foreground">{{ user.email }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <RoleBadge :role="user.role" />
                        <span class="px-2.5 py-1 rounded-full text-xs font-medium"
                            :class="user.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'">
                            {{ user.is_active ? 'Actif' : 'Inactif' }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                    <IdCard class="w-4 h-4 mt-1 text-muted-foreground" />
                    <div>
                        <p class="text-xs text-muted-foreground">Matricule</p>
                        <p class="text-sm font-semibold">{{ user.matricule || '—' }}</p>
                    </div>
                </div>

                <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                    <Mail class="w-4 h-4 mt-1 text-muted-foreground" />
                    <div>
                        <p class="text-xs text-muted-foreground">Email</p>
                        <p class="text-sm font-semibold">{{ user.email }}</p>
                    </div>
                </div>

                <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                    <Phone class="w-4 h-4 mt-1 text-muted-foreground" />
                    <div>
                        <p class="text-xs text-muted-foreground">Telephone</p>
                        <p class="text-sm font-semibold">{{ user.phone || 'Non renseigné' }}</p>
                    </div>
                </div>

                <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                    <CalendarDays class="w-4 h-4 mt-1 text-muted-foreground" />
                    <div>
                        <p class="text-xs text-muted-foreground">Date de naissance</p>
                        <p class="text-sm font-semibold">{{ user.birth_date ? formatDate(user.birth_date) : 'Non renseignée' }}</p>
                    </div>
                </div>

                <div class="rounded-xl border bg-card p-4 flex items-start gap-3">
                    <Building2 class="w-4 h-4 mt-1 text-muted-foreground" />
                    <div>
                        <p class="text-xs text-muted-foreground">Spécialité</p>
                        <p class="text-sm font-semibold">{{ user.specialty || 'Non renseignée' }}</p>
                    </div>
                </div>

                <div class="rounded-xl border bg-card p-4 flex items-start gap-3 md:col-span-2">
                    <MapPin class="w-4 h-4 mt-1 text-muted-foreground" />
                    <div>
                        <p class="text-xs text-muted-foreground">Adresse</p>
                        <p class="text-sm font-semibold">{{ user.address || 'Non renseignée' }}</p>
                    </div>
                </div>

                <div class="rounded-xl border bg-card p-4 flex items-start gap-3 md:col-span-2">
                    <ShieldCheck class="w-4 h-4 mt-1 text-muted-foreground" />
                    <div>
                        <p class="text-xs text-muted-foreground">Permissions</p>
                        <div class="flex flex-wrap gap-2 mt-1">
                            <span v-if="user.permissions?.length" v-for="perm in user.permissions" :key="perm"
                                class="px-2 py-1 text-[10px] rounded-full border bg-muted/30">
                                {{ getPermissionLabel(perm) }}
                            </span>
                            <p v-else class="text-sm text-muted-foreground">Aucune permission.</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border bg-card p-4 flex items-start gap-3 md:col-span-2">
                    <Building2 class="w-4 h-4 text-muted-foreground" />
                    <div class="flex-1">
                        <p class="text-xs text-muted-foreground">Unités affectées</p>
                        <div v-if="user.units?.length" class="grid grid-cols-1 md:grid-cols-2 gap-6 w-full mt-1">
                            <div v-for="unit in user.units" :key="unit.id"
                                class="flex items-center justify-between rounded-xl border p-3 w-full">
                                <div class="flex items-center gap-2">
                                    <Star v-if="unit?.is_primary" class="w-3.5 h-3.5 text-primary fill-primary" />
                                    <span class="text-sm font-medium">{{ unit.name }}</span>
                                </div>
                                <span class="text-xs text-muted-foreground">
                                    {{ getResponsibilityLabel(unit?.responsibility) }}
                                </span>
                            </div>
                        </div>
                        <p v-else class="text-sm text-muted-foreground">Aucune unité affectée.</p>
                    </div>
                </div>
            </div>
        </template>
    </AdminWrapper>
</template>
