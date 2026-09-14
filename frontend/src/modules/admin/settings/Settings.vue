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
    Field,
    FieldError,
    FieldLabel,
    Input,
    Spinner,
    Switch,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    Textarea,
} from '@/components'
import { AdminWrapper } from '../components'
import {
    Cog,
    Pencil,
    Save,
    ChevronLeft,
    Search,
} from 'lucide-vue-next'
import { useSettings } from '@/composables'
import { type Settings, PermissionEnum } from '@/types'
import { toast } from 'vue-sonner'
import { useAuthStore } from '@/stores'

const auth = useAuthStore()

const {
    settings,
    loading,
    fetchSettings,
    updateSetting,
    validationErrors,
} = useSettings()

const groupLabels: Record<string, string> = {
    general: 'Général',
    legal_infos: 'Informations légales',
    facturation: 'Facturation',
    finance: 'Finance',
    clinique: 'Clinique',
    stock: 'Logistique et stock',
}

function groupLabel(group: string) {
    return groupLabels[group] ?? group
}

const groupedSettings = computed(() => {
    const groups = new Map<string, Settings[]>()

    for (const setting of settings.value) {
        if (selectedGroup.value !== 'all' && setting.group !== selectedGroup.value) continue
        const search = searchQuery.value.trim().toLocaleLowerCase('fr-FR')
        if (search && ![setting.label, setting.key, setting.description, groupLabel(setting.group)].some((value) => value?.toLocaleLowerCase('fr-FR').includes(search))) continue
        if (!groups.has(setting.group)) groups.set(setting.group, [])
        groups.get(setting.group)!.push(setting)
    }

    return Array.from(groups.entries()).map(([group, items]) => ({
        group,
        label: groupLabel(group),
        items,
    }))
})
const searchQuery = ref('')
const selectedGroup = ref('all')
const groupOptions = computed(() => [...new Set(settings.value.map((setting) => setting.group))].sort())
const loadError = computed(() => validationErrors.value.general?.[0] ?? null)

// ------- Edit dialog -------
const editDialogOpen = ref(false)
const selectedSetting = ref<Settings | null>(null)
const submitting = ref(false)

const form = ref<{ value: string; boolValue: boolean }>({
    value: '',
    boolValue: false,
})
const formErrors = ref<Record<string, string>>({})

function openEdit(setting: Settings) {
    selectedSetting.value = setting
    form.value = {
        value: setting.value ?? '',
        boolValue: setting.value === '1' || setting.value === 'true',
    }
    formErrors.value = {}
    editDialogOpen.value = true
}

function closeEditDialog() {
    editDialogOpen.value = false
    selectedSetting.value = null
    formErrors.value = {}
}

function validateForm(): boolean {
    formErrors.value = {}

    if (selectedSetting.value?.type !== 'boolean') {
        if (!form.value.value || !form.value.value.trim()) {
            formErrors.value.value = 'La valeur est obligatoire.'
        }
    }

    return Object.keys(formErrors.value).length === 0
}

async function submitForm() {
    if (submitting.value || !selectedSetting.value) return
    if (!validateForm()) return

    const payload = {
        value: selectedSetting.value.type === 'boolean'
            ? (form.value.boolValue ? '1' : '0')
            : form.value.value.trim(),
    }

    submitting.value = true

    try {
        await updateSetting(selectedSetting.value.id, payload)
        toast.success('Paramètre mis à jour avec succès.')
        await fetchSettings()
        closeEditDialog()
    } catch {
        toast.error('Une erreur est survenue.')
    } finally {
        submitting.value = false
    }
}

function displayValue(setting: Settings) {
    if (setting.type === 'boolean') {
        return setting.value === '1' || setting.value === 'true' ? 'Activé' : 'Désactivé'
    }
    return setting.value || '—'
}

onMounted(fetchSettings)
</script>

<template>
    <AdminWrapper title="Paramètres">
        <div v-if="loading" class="space-y-6">
            <div v-for="i in 2" :key="i" class="rounded-2xl border p-4 space-y-3 animate-pulse">
                <div class="h-4 w-32 bg-muted rounded-full" />
                <div class="h-10 bg-muted rounded-xl" />
                <div class="h-10 bg-muted rounded-xl" />
            </div>
        </div>

        <div v-else class="space-y-8">
            <div class="flex flex-col gap-3 border-b pb-5 sm:flex-row">
                <div class="relative flex-1"><Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" /><Input v-model="searchQuery" class="pl-9" placeholder="Rechercher un paramètre..." /></div>
                <Select v-model="selectedGroup"><SelectTrigger class="sm:w-64"><SelectValue placeholder="Tous les domaines" /></SelectTrigger><SelectContent><SelectItem value="all">Tous les domaines</SelectItem><SelectItem v-for="group in groupOptions" :key="group" :value="group">{{ groupLabel(group) }}</SelectItem></SelectContent></Select>
            </div>
            <div v-if="loadError" class="border border-destructive/40 bg-destructive/5 p-4 text-sm text-destructive">{{ loadError }}</div>
            <div v-for="group in groupedSettings" :key="group.group" class="space-y-3">
                <div class="flex items-center gap-2">
                    <div class="w-1 h-4 rounded-full bg-secondary" />
                    <h3 class="font-semibold text-sm">{{ group.label }}</h3>
                </div>

                <div class="rounded-2xl border overflow-hidden divide-y divide-border">
                    <div v-for="setting in group.items" :key="setting.id"
                        class="flex items-center justify-between gap-4 px-4 py-3 bg-card hover:bg-muted/30 transition-colors">
                        <div class="flex items-start gap-3 min-w-0">
                            <div class="w-8 h-8 rounded-lg bg-primary/10 flex items-center justify-center flex-shrink-0">
                                <Cog class="w-4 h-4 text-primary" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold truncate">{{ setting.label || setting.key }}</p>
                                <p v-if="setting.description" class="text-xs text-muted-foreground truncate">
                                    {{ setting.description }}
                                </p>
                                <p class="text-secondary mt-2 font-bold">{{ displayValue(setting) }}</p>
                            </div>
                        </div>

                        <Button variant="ghost" size="icon" v-if="auth.can(PermissionEnum.UPDATE_SETTINGS)"
                            class="h-8 w-8 flex-shrink-0" @click="openEdit(setting)" title="Modifier">
                            <Pencil class="w-3.5 h-3.5" />
                        </Button>
                    </div>
                </div>
            </div>

            <div v-if="!loadError && groupedSettings.length === 0"
                class="rounded-2xl border border-dashed py-10 text-center text-sm text-muted-foreground">
                Aucun paramètre disponible.
            </div>
        </div>
    </AdminWrapper>

    <Dialog v-model:open="editDialogOpen">
        <DialogContent class="sm:max-w-lg w-full max-h-[90vh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle class="text-base">
                    Modifier « {{ selectedSetting?.label || selectedSetting?.key }} »
                </DialogTitle>
                <DialogDescription v-if="selectedSetting?.description" class="text-sm leading-relaxed">
                    {{ selectedSetting.description }}
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-6">
                <Field v-if="selectedSetting?.type === 'boolean'">
                    <div class="flex items-center justify-between">
                        <FieldLabel>Valeur</FieldLabel>
                        <Switch v-model="form.boolValue" />
                    </div>
                </Field>

                <Field v-else-if="selectedSetting?.type === 'json'">
                    <FieldLabel>Valeur JSON</FieldLabel>
                    <Textarea v-model="form.value" rows="10" class="font-mono text-xs" placeholder='{"clé":"valeur"}' />
                    <FieldError v-if="formErrors.value">{{ formErrors.value }}</FieldError>
                    <FieldError v-else-if="validationErrors?.value?.[0]">{{ validationErrors.value[0] }}</FieldError>
                </Field>

                <Field v-else>
                    <FieldLabel>
                        Valeur
                        <span class="text-destructive text-xs">*</span>
                    </FieldLabel>
                    <Input v-model="form.value" :type="selectedSetting?.type === 'integer' ? 'number' : 'text'" :min="selectedSetting?.type === 'integer' ? 0 : undefined" :placeholder="selectedSetting?.label || 'Valeur'" />
                    <FieldError v-if="formErrors.value">{{ formErrors.value }}</FieldError>
                    <FieldError v-else-if="validationErrors?.value?.[0]">{{ validationErrors.value[0] }}</FieldError>
                </Field>

                <div class="flex items-center justify-between gap-3 pt-2">
                    <Button variant="outline" type="button" class="gap-2" @click="closeEditDialog">
                        <ChevronLeft class="w-4 h-4" />
                        Retour
                    </Button>

                    <Button class="gap-2" :disabled="submitting" @click="submitForm">
                        <template v-if="submitting">
                            <Spinner class="w-4 h-4 text-white" />
                            Envoi en cours...
                        </template>
                        <template v-else>
                            <Save class="w-4 h-4" />
                            Enregistrer
                        </template>
                    </Button>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>