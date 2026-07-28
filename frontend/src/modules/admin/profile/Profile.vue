<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import {
    Avatar,
    AvatarFallback,
    Badge,
    Button,
    Card,
    CardContent,
    CardFooter,
    Field,
    FieldError,
    FieldGroup,
    FieldLabel,
    Input,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    Tabs,
    TabsContent,
    TabsList,
    TabsTrigger,
} from '@/components'
import { AdminWrapper } from '../components'
import {
    Camera,
    Eye,
    EyeOff,
    IdCard,
    KeyRound,
    Lock,
    Mail,
    MapPin,
    Phone,
    Save,
    ShieldCheck,
    Stethoscope,
    User,
} from 'lucide-vue-next'
import { useAuthStore } from '@/stores'
import { useProfile } from '@/composables'
import { getRoleLabel } from '@/composables'
import { UserGender, UserTitle } from '@/types'
import { toast } from 'vue-sonner'
import RoleBadge from '@/components/role/RoleBadge.vue'

const authStore = useAuthStore()
const { user } = storeToRefs(authStore)

const { validationErrors, updateInfos, updatePassword } = useProfile()

const activeTab = ref<'info' | 'security'>('info')

const infosForm = ref({
    title: '' as UserTitle | '',
    first_name: '',
    last_name: '',
    email: '',
    gender: '' as UserGender | '',
    birth_date: '',
    phone: '',
    address: '',
    specialty: '',
    profile_photo: '',
})

const uploadForm = ref({
    file_path: '',
    file_name: '',
})

watch(
    () => user.value,
    (currentUser) => {
        infosForm.value = {
            title: currentUser?.title ?? '',
            first_name: currentUser?.first_name ?? '',
            last_name: currentUser?.last_name ?? '',
            email: currentUser?.email ?? '',
            phone: currentUser?.phone ?? '',
            gender: currentUser?.gender ?? '',
            birth_date: currentUser?.birth_date ? String(currentUser.birth_date).slice(0, 10) : '',
            address: currentUser?.address ?? '',
            specialty: currentUser?.specialty ?? '',
            profile_photo: currentUser?.profile_photo ?? '',
        }

        uploadForm.value = {
            file_path: currentUser?.profile_photo ?? '',
            file_name: currentUser?.profile_photo?.split('/').pop() ?? '',
        }
    },
    { immediate: true },
)

const pwForm = ref({
    current_password: '',
    password: '',
    password_confirmation: '',
})

const showCurrent = ref(false)
const showPassword = ref(false)
const showConfirm = ref(false)

const savingInfos = ref(false)
const savingPassword = ref(false)

const roleText = computed(() => {
    const role = user.value?.role
    return role ? getRoleLabel(role) : 'Utilisateur'
})

const titleOptions = [
    { value: UserTitle.DR, label: 'Dr' },
    { value: UserTitle.PR, label: 'Pr' },
    { value: UserTitle.MR, label: 'M.' },
    { value: UserTitle.MME, label: 'Mme' },
    { value: UserTitle.MLLE, label: 'Mlle' },
]

const genderOptions = [
    { value: UserGender.MALE, label: 'Masculin' },
    { value: UserGender.FEMALE, label: 'Feminin' },
]

const isInfosValid = computed(() => {
    return (
        !!infosForm.value.first_name.trim() &&
        !!infosForm.value.last_name.trim() &&
        !!infosForm.value.email.trim()
    )
})

const isPwValid = computed(() => {
    return (
        !!pwForm.value.current_password &&
        !!pwForm.value.password &&
        !!pwForm.value.password_confirmation
    )
})

async function saveInfos() {
    savingInfos.value = true

    try {
        const updatedUser = await updateInfos({
            title: infosForm.value.title || null,
            first_name: infosForm.value.first_name,
            last_name: infosForm.value.last_name,
            email: infosForm.value.email,
            gender: infosForm.value.gender || null,
            birth_date: infosForm.value.birth_date || null,
            phone: infosForm.value.phone.trim(),
            address: infosForm.value.address || null,
            specialty: infosForm.value.specialty || null,
            profile_photo: infosForm.value.profile_photo || null,
        })

        authStore.user = updatedUser
        toast.success('Informations modifiées avec succès.')
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        savingInfos.value = false
    }
}

async function savePassword() {
    savingPassword.value = true

    try {
        await updatePassword(pwForm.value)

        pwForm.value = {
            current_password: '',
            password: '',
            password_confirmation: '',
        }

        toast.success('Mot de passe modifié avec succès.')
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        savingPassword.value = false
    }
}
</script>

<template>
    <AdminWrapper title="Mon profil">
        <div class="mx-auto space-y-8">
            <div class="relative rounded-2xl border bg-card shadow-sm overflow-hidden">

                <div class="px-6 pt-8 pb-5 flex flex-col sm:flex-row sm:items-center gap-5">
                    <div class="relative shrink-0 w-24 h-24">
                        <Avatar class="w-24 h-24 border-4 border-secondary/20">
                            <!-- <img v-if="photoUrl" :src="photoUrl" alt="Photo de profil" class="w-full h-full object-cover" /> -->
                            <AvatarFallback class="font-display text-3xl font-semibold">
                                {{ user?.initials }}
                            </AvatarFallback>
                        </Avatar>

                        <!-- <div v-if="uploading" class="absolute inset-0 rounded-full bg-black/45 flex items-center justify-center">
                            <span class="font-mono-badge text-xs font-medium text-white">{{ uploadProgress }}%</span>
                        </div>

                        <label
                            v-else
                            class="avatar-edit absolute inset-0 rounded-full flex items-center justify-center cursor-pointer bg-black/0 hover:bg-black/45 transition-colors group"
                        >
                            <input type="file" accept="image/*" class="sr-only" @change="handleUpload" />
                            <Camera class="w-5 h-5 text-white opacity-0 group-hover:opacity-100 transition-opacity" />
                        </label> -->
                    </div>

                    <div class="flex-1 min-w-0">
                        <p
                            class="font-display text-2xl md:text-[28px] font-semibold leading-tight text-foreground truncate">
                            {{ user?.full_name }}
                        </p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-2">
                            <RoleBadge :role="user?.role" class="shrink-0" />

                            <span
                                class="font-mono inline-flex items-center gap-1 text-xs text-muted-foreground tracking-wide">
                                <IdCard class="w-3.5 h-3.5" />
                                {{ user?.matricule ?? '—' }}
                            </span>
                        </div>
                    </div>

                    <div class="flex sm:flex-col items-start sm:items-end gap-2 shrink-0">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium"
                            :class="user?.is_active
                                ? 'bg-emerald-200 dark:bg-emerald-600 text-emerald-500 dark:text-white'
                                : 'bg-zinc-100 text-muted-foreground'
                                ">
                            <span class="w-1.5 h-1.5 rounded-full"
                                :class="user?.is_active ? 'bg-emerald-500 dark:bg-white' : 'bg-muted'" />
                            {{ user?.is_active ? 'Actif' : 'Inactif' }}
                        </span>
                    </div>
                </div>

                <div class="border-t border-dashed border-border/50 px-6 py-4 flex flex-wrap gap-x-8 gap-y-2">
                    <span class="inline-flex items-center gap-1.5 text-sm text-muted-foreground min-w-0">
                        <Mail class="w-3.5 h-3.5 shrink-0" />
                        <span class="truncate">{{ user?.email || '—' }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-sm text-muted-foreground">
                        <Phone class="w-3.5 h-3.5 shrink-0" />
                        {{ user?.phone || '—' }}
                    </span>
                    <span v-if="user?.specialty" class="inline-flex items-center gap-1.5 text-sm text-muted-foreground">
                        <Stethoscope class="w-3.5 h-3.5 shrink-0" />
                        {{ user?.specialty }}
                    </span>
                </div>
            </div>

            <Tabs v-model="activeTab">
                <TabsList class="h-10">
                    <TabsTrigger value="info" @click="activeTab = 'info'" class="cursor-pointer">
                        <User class="w-4 h-4" />
                        Informations
                    </TabsTrigger>
                    <TabsTrigger value="security" @click="activeTab = 'security'" class="cursor-pointer">
                        <KeyRound class="w-4 h-4" />
                        Sécurité
                    </TabsTrigger>
                </TabsList>

                <TabsContent value="info">
                    <Card>
                        <CardContent>
                            <FieldGroup class="grid md:grid-cols-2 gap-6">
                                <Field>
                                    <FieldLabel>Matricule</FieldLabel>
                                    <Input :model-value="user?.matricule ?? ''" disabled class="font-mono" />
                                </Field>

                                <Field>
                                    <FieldLabel>Rôle</FieldLabel>
                                    <Input :model-value="roleText" disabled />
                                </Field>

                                <Field>
                                    <FieldLabel>Titre</FieldLabel>
                                    <Select v-model="infosForm.title">
                                        <SelectTrigger>
                                            <SelectValue placeholder="Selectionner" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem v-for="item in titleOptions" :key="item.value"
                                                :value="item.value">
                                                {{ item.label }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </Field>

                                <Field>
                                    <FieldLabel>
                                        <User class="w-3.5 h-3.5" />
                                        Prénom
                                    </FieldLabel>
                                    <Input v-model="infosForm.first_name" placeholder="John" />
                                    <FieldError v-if="validationErrors.first_name?.[0]">
                                        {{ validationErrors.first_name[0] }}
                                    </FieldError>
                                </Field>

                                <Field>
                                    <FieldLabel>
                                        <User class="w-3.5 h-3.5" />
                                        Nom
                                    </FieldLabel>
                                    <Input v-model="infosForm.last_name" placeholder="Doe" />
                                    <FieldError v-if="validationErrors.last_name?.[0]">
                                        {{ validationErrors.last_name[0] }}
                                    </FieldError>
                                </Field>

                                <Field>
                                    <FieldLabel>
                                        <Mail class="w-3.5 h-3.5" />
                                        Email
                                    </FieldLabel>
                                    <Input type="email" v-model="infosForm.email" placeholder="johndoe@mail.com" />
                                    <FieldError v-if="validationErrors.email?.[0]">
                                        {{ validationErrors.email[0] }}
                                    </FieldError>
                                </Field>

                                <Field>
                                    <FieldLabel>Genre</FieldLabel>
                                    <Select v-model="infosForm.gender">
                                        <SelectTrigger>
                                            <SelectValue placeholder="Selectionner" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem v-for="item in genderOptions" :key="item.value"
                                                :value="item.value">
                                                {{ item.label }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </Field>

                                <Field>
                                    <FieldLabel>Date de naissance</FieldLabel>
                                    <Input type="date" v-model="infosForm.birth_date" />
                                </Field>

                                <Field>
                                    <FieldLabel>
                                        <Phone class="w-3.5 h-3.5" />
                                        Telephone
                                    </FieldLabel>
                                    <Input v-model="infosForm.phone" placeholder="+228 XX XX XX XX" />
                                    <FieldError v-if="validationErrors.phone?.[0]">
                                        {{ validationErrors.phone[0] }}
                                    </FieldError>
                                </Field>

                                <Field>
                                    <FieldLabel>
                                        <Stethoscope class="w-3.5 h-3.5" />
                                        Specialite
                                    </FieldLabel>
                                    <Input v-model="infosForm.specialty" placeholder="Cardiologie, Pédiatrie..." />
                                    <FieldError v-if="validationErrors.specialty?.[0]">
                                        {{ validationErrors.specialty[0] }}
                                    </FieldError>
                                </Field>

                                <Field class="md:col-span-2">
                                    <FieldLabel>
                                        <MapPin class="w-3.5 h-3.5" />
                                        Adresse
                                    </FieldLabel>
                                    <Input v-model="infosForm.address" placeholder="Lomé, Togo" />
                                    <FieldError v-if="validationErrors.address?.[0]">
                                        {{ validationErrors.address[0] }}
                                    </FieldError>
                                </Field>
                            </FieldGroup>
                        </CardContent>

                        <CardFooter class="pt-4 flex justify-end border-t border-border/50">
                            <Button @click="saveInfos" :disabled="savingInfos || !isInfosValid">
                                <Save class="w-4 h-4" />
                                {{ savingInfos ? 'Enregistrement...' : 'Enregistrer' }}
                            </Button>
                        </CardFooter>
                    </Card>
                </TabsContent>

                <TabsContent value="security">
                    <Card>
                        <CardContent>
                            <FieldGroup class="grid md:grid-cols-2 gap-6">
                                <div class="md:col-span-2 grid md:grid-cols-2 gap-6">
                                    <Field>
                                        <FieldLabel>Mot de passe actuel</FieldLabel>
                                        <div class="relative">
                                            <Input :type="showCurrent ? 'text' : 'password'"
                                                v-model="pwForm.current_password" placeholder="••••••••"
                                                class="pr-10" />

                                            <button type="button"
                                                class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground transition-colors"
                                                @click="showCurrent = !showCurrent">
                                                <EyeOff v-if="showCurrent" class="w-4 h-4" />
                                                <Eye v-else class="w-4 h-4" />
                                            </button>
                                        </div>
                                        <FieldError v-if="validationErrors.current_password?.[0]">
                                            {{ validationErrors.current_password[0] }}
                                        </FieldError>
                                    </Field>
                                </div>

                                <Field>
                                    <FieldLabel>Nouveau mot de passe</FieldLabel>
                                    <div class="relative">
                                        <Input :type="showPassword ? 'text' : 'password'" v-model="pwForm.password"
                                            placeholder="••••••••" class="pr-10" />
                                        <button type="button"
                                            class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground transition-colors"
                                            @click="showPassword = !showPassword">
                                            <EyeOff v-if="showPassword" class="w-4 h-4" />
                                            <Eye v-else class="w-4 h-4" />
                                        </button>
                                    </div>
                                    <FieldError v-if="validationErrors.password?.[0]">
                                        {{ validationErrors.password[0] }}
                                    </FieldError>
                                </Field>

                                <Field>
                                    <FieldLabel>Confirmer le mot de passe</FieldLabel>
                                    <div class="relative">
                                        <Input :type="showConfirm ? 'text' : 'password'"
                                            v-model="pwForm.password_confirmation" placeholder="••••••••"
                                            class="pr-10" />
                                        <button type="button"
                                            class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground transition-colors"
                                            @click="showConfirm = !showConfirm">
                                            <EyeOff v-if="showConfirm" class="w-4 h-4" />
                                            <Eye v-else class="w-4 h-4" />
                                        </button>
                                    </div>
                                    <FieldError v-if="validationErrors.password_confirmation?.[0]">
                                        {{ validationErrors.password_confirmation[0] }}
                                    </FieldError>
                                </Field>
                            </FieldGroup>
                        </CardContent>

                        <CardFooter class="pt-4 flex justify-end border-t border-border/50">
                            <Button @click="savePassword" :disabled="savingPassword || !isPwValid">
                                <Lock class="w-4 h-4" />
                                {{ savingPassword ? 'Changement...' : 'Changer le mot de passe' }}
                            </Button>
                        </CardFooter>
                    </Card>
                </TabsContent>
            </Tabs>
        </div>
    </AdminWrapper>
</template>

<style scoped>
.tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.45rem 0.9rem;
    border-radius: 0.4rem;
    font-size: 0.875rem;
    font-weight: 500;
    color: #5b6b64;
    transition: all 0.15s ease;
}

.tab-btn:hover {
    color: #16211d;
}

.tab-btn-active {
    background: white;
    color: #0f6e5c;
    box-shadow: 0 1px 2px rgba(16, 33, 29, 0.08);
}
</style>