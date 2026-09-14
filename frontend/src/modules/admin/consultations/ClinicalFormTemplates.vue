<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { AdminWrapper } from '../components'
import {
    Badge,
    Button,
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    Field,
    FieldLabel,
    Input,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    Spinner,
    Switch,
    Textarea,
} from '@/components'
import {
    ClinicalFormTemplatesService,
    UnitsService,
    PrestationUnitsService,
    type ClinicalFieldType,
    type ClinicalFormTemplateInput,
    type ClinicalFormTemplateRecord,
} from '@/services'
import { ClipboardPlus, Eye, FileText, Pencil, Plus, Send, CheckCircle2, Clock3, Trash2 } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

const props = withDefaults(defineProps<{ fixedModule?: 'consultation' | 'care' }>(), { fixedModule: undefined })
const pageTitle = computed(() => props.fixedModule === 'care' ? 'Modèles de soins' : props.fixedModule === 'consultation' ? 'Modèles de consultation' : 'Modèles cliniques')

const templates = ref<ClinicalFormTemplateRecord[]>([])
const units = ref<Array<{ id: number; name: string }>>([])
const prestationUnits = ref<any[]>([])
const loading = ref(true)
const error = ref<string | null>(null)
const dialogOpen = ref(false)
const viewDialogOpen = ref(false)
const submitting = ref(false)
const publishingId = ref<number | null>(null)
const editingTemplateId = ref<number | null>(null)
const viewedTemplate = ref<ClinicalFormTemplateRecord | null>(null)

const fieldTypes: Array<{ value: ClinicalFieldType; label: string }> = [
    { value: 'text', label: 'Texte court' },
    { value: 'long_text', label: 'Texte long' },
    { value: 'integer', label: 'Nombre entier' },
    { value: 'decimal', label: 'Nombre décimal' },
    { value: 'date', label: 'Date' },
    { value: 'time', label: 'Heure' },
    { value: 'boolean', label: 'Oui / Non' },
    { value: 'single_choice', label: 'Choix unique' },
    { value: 'multiple_choice', label: 'Choix multiples' },
]

function emptyField() {
    return {
        field_key: '',
        label: '',
        field_type: 'text' as ClinicalFieldType,
        unit: '',
        options_text: '',
        is_required: false,
    }
}
function emptyForm(): ClinicalFormTemplateInput & {
    unit: string
    description: string
    sections: Array<any>
} {
    return {
        unit_id: null,
            prestation_unit_id: null,
        module_type: 'consultation',
        unit: '',
        name: '',
        description: '',
        sections: [{ label: 'Évaluation clinique', description: '', fields: [emptyField()] }],
    }
}
const form = ref(emptyForm())

const sortedTemplates = computed(() =>
    [...templates.value].sort((left, right) => right.id - left.id),
)
const availableTemplatePrestations = computed(() => prestationUnits.value.filter((item) => !props.fixedModule || item.prestation?.module_type === props.fixedModule))
const publishedTemplates = computed(() => templates.value.filter((template) => template.status === 'published').length)
const draftTemplates = computed(() => templates.value.filter((template) => template.status === 'draft').length)
function statusLabel(status: string) {
    return (
        ({ draft: 'Brouillon', published: 'Publié', retired: 'Retiré' } as Record<string, string>)[
            status
        ] ?? status
    )
}
function requiresOptions(type: ClinicalFieldType) {
    return type === 'single_choice' || type === 'multiple_choice'
}

async function load() {
    loading.value = true
    error.value = null
    try {
        const [loadedTemplates, loadedUnits] = await Promise.all([
            ClinicalFormTemplatesService.getAll(props.fixedModule ? { module_type: props.fixedModule } : {}),
            UnitsService.getActiveUnits(),
        ])
        prestationUnits.value = (await PrestationUnitsService.getAll({ page: 1, per_page: 100, priced_only: true })).data
        templates.value = loadedTemplates
        units.value = loadedUnits
    } catch {
        error.value = 'Impossible de charger les modèles de consultation.'
    } finally {
        loading.value = false
    }
}
function openCreate() {
    editingTemplateId.value = null
    form.value = emptyForm()
    if (props.fixedModule) form.value.module_type = props.fixedModule
    dialogOpen.value = true
}
function openEdit(template: ClinicalFormTemplateRecord) {
    editingTemplateId.value = template.id
    form.value = {
        unit_id: template.unit_id,
        prestation_unit_id: template.prestation_unit_id ?? null,
        module_type: template.module_type,
        unit: String(template.unit_id ?? ''),
        name: template.name,
        description: template.description ?? '',
        sections: template.sections.map((section) => ({
            label: section.label,
            description: section.description ?? '',
            fields: section.fields.map((field) => ({
                field_key: field.field_key,
                label: field.label,
                field_type: field.field_type,
                unit: field.unit ?? '',
                options_text: (field.options ?? []).join(', '),
                is_required: field.is_required,
            })),
        })),
    }
    dialogOpen.value = true
}
async function view(template: ClinicalFormTemplateRecord) {
    try {
        viewedTemplate.value = await ClinicalFormTemplatesService.getById(template.id)
        viewDialogOpen.value = true
    } catch {
        toast.error('Impossible de charger le modèle clinique.')
    }
}
function addSection() {
    form.value.sections.push({ label: '', description: '', fields: [emptyField()] })
}
function removeSection(index: number | string) {
    if (form.value.sections.length > 1) form.value.sections.splice(Number(index), 1)
}
function addField(section: any) {
    section.fields.push(emptyField())
}
function removeField(section: any, index: number | string) {
    if (section.fields.length > 1) section.fields.splice(Number(index), 1)
}

async function create() {
    if (
        !form.value.name.trim() ||
        !form.value.unit ||
        (props.fixedModule === 'care' && !form.value.prestation_unit_id) ||
        form.value.sections.some(
            (section) =>
                !section.label.trim() ||
                section.fields.some((field: any) => !field.field_key.trim() || !field.label.trim()),
        )
    ) {
        toast.error('Renseignez le nom, le service, les sections et tous les champs.')
        return
    }
    submitting.value = true
    try {
        const payload = {
            unit_id: Number(form.value.unit),
            prestation_unit_id: form.value.prestation_unit_id ? Number(form.value.prestation_unit_id) : null,
            module_type: form.value.module_type,
            name: form.value.name.trim(),
            description: form.value.description || null,
            sections: form.value.sections.map((section, sectionIndex) => ({
                label: section.label.trim(),
                description: section.description || null,
                sort_order: sectionIndex,
                fields: section.fields.map((field: any, fieldIndex: number) => ({
                    field_key: field.field_key.trim(),
                    label: field.label.trim(),
                    field_type: field.field_type,
                    unit: field.unit || null,
                    options: requiresOptions(field.field_type)
                        ? field.options_text
                              .split(',')
                              .map((option: string) => option.trim())
                              .filter(Boolean)
                        : [],
                    is_required: field.is_required,
                    sort_order: fieldIndex,
                })),
            })),
        }
        const template = editingTemplateId.value
            ? await ClinicalFormTemplatesService.update(editingTemplateId.value, payload)
            : await ClinicalFormTemplatesService.create(payload)
        templates.value = editingTemplateId.value
            ? templates.value.map((item) => (item.id === template.id ? template : item))
            : [template, ...templates.value]
        dialogOpen.value = false
        toast.success(
            editingTemplateId.value
                ? 'Modèle clinique mis à jour.'
                : 'Modèle clinique créé en brouillon.',
        )
    } catch (requestError: any) {
        toast.error(requestError?.message ?? 'Impossible d’enregistrer le modèle clinique.')
    } finally {
        submitting.value = false
    }
}

async function publish(template: ClinicalFormTemplateRecord) {
    publishingId.value = template.id
    try {
        const published = await ClinicalFormTemplatesService.publish(template.id)
        templates.value = templates.value.map((item) =>
            item.id === published.id ? published : item,
        )
        toast.success('Modèle clinique publié.')
    } catch (requestError: any) {
        toast.error(requestError?.message ?? 'Impossible de publier ce modèle.')
    } finally {
        publishingId.value = null
    }
}

onMounted(load)
</script>

<template>
    <AdminWrapper :title="pageTitle">
        <template #actions
            ><Button class="gap-2" @click="openCreate"
                ><Plus class="h-4 w-4" /> Nouveau modèle</Button
            ></template
        >
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1"><div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-1"><FileText class="w-4 h-4 text-slate-500" /></div><p class="text-2xl font-bold leading-none">{{ templates.length }}</p><p class="text-xs text-muted-foreground">Modèles</p></div>
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1"><div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950 flex items-center justify-center mb-1"><CheckCircle2 class="w-4 h-4 text-emerald-600" /></div><p class="text-2xl font-bold leading-none text-emerald-600">{{ publishedTemplates }}</p><p class="text-xs text-muted-foreground">Publiés</p></div>
            <div class="rounded-2xl border bg-card p-4 flex flex-col gap-1"><div class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950 flex items-center justify-center mb-1"><Clock3 class="w-4 h-4 text-amber-600" /></div><p class="text-2xl font-bold leading-none text-amber-600">{{ draftTemplates }}</p><p class="text-xs text-muted-foreground">Brouillons</p></div>
        </div>
        <div
            v-if="loading"
            class="flex items-center gap-2 rounded-2xl border bg-card p-6 text-sm text-muted-foreground"
        >
            <Spinner class="h-4 w-4" /> Chargement des modèles...
        </div>
        <div
            v-else-if="error"
            class="rounded-2xl border border-destructive/40 bg-destructive/5 p-4 text-sm text-destructive"
        >
            {{ error }} <Button variant="ghost" size="sm" @click="load">Réessayer</Button>
        </div>
        <div v-else-if="!templates.length" class="rounded-2xl border border-dashed p-10 text-center">
            <ClipboardPlus class="mx-auto mb-3 h-6 w-6 text-muted-foreground" />
            <h2 class="font-semibold">Aucun modèle clinique</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Créez un modèle adapté à un service avant d’ouvrir une consultation.
            </p>
            <Button class="mt-4 gap-2" @click="openCreate"
                ><Plus class="h-4 w-4" /> Créer un modèle</Button
            >
        </div>
        <div v-else class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <section v-for="template in sortedTemplates" :key="template.id" class="rounded-2xl border bg-card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold">{{ template.name }}</h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{ template.module_type === 'care' ? 'Soins' : 'Consultation' }} ·
                            {{ prestationUnits.find((item) => item.id === template.prestation_unit_id)?.prestation?.name ?? '' }} ·
                            {{
                                units.find((unit) => unit.id === template.unit_id)?.name ??
                                'Service non renseigné'
                            }}
                        </p>
                    </div>
                    <Badge variant="outline">{{ statusLabel(template.status) }}</Badge>
                </div>
                <p class="mt-4 text-sm text-muted-foreground">
                    {{ template.sections.length }} section(s) ·
                    {{
                        template.sections.reduce(
                            (count, section) => count + section.fields.length,
                            0,
                        )
                    }}
                    champ(s)
                </p>
                <div class="mt-4 flex gap-2">
                    <Button variant="outline" size="sm" class="flex-1 gap-2" @click="view(template)"
                        ><Eye class="h-4 w-4" /> Voir</Button
                    ><Button
                        variant="outline"
                        size="sm"
                        class="flex-1 gap-2"
                        @click="openEdit(template)"
                        ><Pencil class="h-4 w-4" /> Modifier</Button
                    >
                </div>
                <Button
                    v-if="template.status !== 'published'"
                    class="mt-2 w-full gap-2"
                    :disabled="publishingId === template.id"
                    @click="publish(template)"
                    ><Send class="h-4 w-4" />
                    {{ publishingId === template.id ? 'Publication...' : 'Publier' }}</Button
                >
            </section>
        </div>

        <Dialog v-model:open="dialogOpen"
            ><DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-4xl"
                ><DialogHeader
                    ><DialogTitle>Nouveau modèle clinique</DialogTitle
                    ><DialogDescription
                        >Créez le modèle de référence d’un service. Il peut être modifié après sa
                        publication.</DialogDescription
                    ></DialogHeader
                >
                <div class="space-y-5">
                    <div class="grid gap-4 sm:grid-cols-3">
                        <Field class="sm:col-span-2"
                            ><FieldLabel>Nom du modèle</FieldLabel
                            ><Input
                                v-model="form.name"
                                placeholder="Ex : Consultation cardiologie" /></Field
                        ><Field v-if="!props.fixedModule"
                            ><FieldLabel>Module</FieldLabel
                            ><Select v-model="form.module_type"
                                ><SelectTrigger><SelectValue placeholder="Choisir le module" /></SelectTrigger
                                ><SelectContent><SelectItem value="consultation">Consultation</SelectItem><SelectItem value="care">Soins</SelectItem></SelectContent
                            ></Select
                        ></Field
                        ><Field v-if="props.fixedModule === 'care'" class="sm:col-span-3"
                            ><FieldLabel>Prestation de soin</FieldLabel
                            ><Select v-model="form.prestation_unit_id" @update:model-value="(value) => { const selected = prestationUnits.find((item) => item.id === Number(value)); form.unit = selected?.unit?.id ? String(selected.unit.id) : form.unit }"
                                ><SelectTrigger><SelectValue placeholder="Choisir la prestation de soin" /></SelectTrigger
                                ><SelectContent><SelectItem v-for="item in availableTemplatePrestations" :key="item.id" :value="String(item.id)">{{ item.prestation?.name }} · {{ item.unit?.name ?? 'Unité' }}</SelectItem></SelectContent
                            ></Select
                        ></Field
                        ><Field class="sm:col-span-3"
                            ><FieldLabel>Service</FieldLabel
                            ><Select v-model="form.unit"
                                ><SelectTrigger
                                    ><SelectValue placeholder="Choisir le service" /></SelectTrigger
                                ><SelectContent
                                    ><SelectItem
                                        v-for="unit in units"
                                        :key="unit.id"
                                        :value="String(unit.id)"
                                        >{{ unit.name }}</SelectItem
                                    ></SelectContent
                                ></Select
                            ></Field
                        ><Field class="sm:col-span-3"
                            ><FieldLabel>Description</FieldLabel
                            ><Textarea v-model="form.description" rows="2"
                        /></Field>
                    </div>
                    <section
                        v-for="(section, sectionIndex) in form.sections"
                        :key="sectionIndex"
                        class="rounded-lg border bg-muted/20 p-4 space-y-4"
                    >
                        <div class="flex gap-3">
                            <Field class="flex-1"
                                ><FieldLabel>Section</FieldLabel
                                ><Input
                                    v-model="section.label"
                                    placeholder="Ex : Examen cardiovasculaire" /></Field
                            ><Button
                                variant="ghost"
                                size="icon"
                                title="Supprimer la section"
                                :disabled="form.sections.length === 1"
                                @click="removeSection(sectionIndex)"
                                ><Trash2 class="h-4 w-4"
                            /></Button>
                        </div>
                        <Field
                            ><FieldLabel>Description</FieldLabel
                            ><Input v-model="section.description"
                        /></Field>
                        <div
                            v-for="(field, fieldIndex) in section.fields"
                            :key="fieldIndex"
                            class="grid gap-3 border-t pt-4 sm:grid-cols-6"
                        >
                            <Field class="sm:col-span-2"
                                ><FieldLabel>Libellé</FieldLabel
                                ><Input
                                    v-model="field.label"
                                    placeholder="Ex : Pression artérielle" /></Field
                            ><Field
                                ><FieldLabel>Clé</FieldLabel
                                ><Input v-model="field.field_key" placeholder="pressure" /></Field
                            ><Field class="sm:col-span-2"
                                ><FieldLabel>Type</FieldLabel
                                ><Select v-model="field.field_type"
                                    ><SelectTrigger><SelectValue /></SelectTrigger
                                    ><SelectContent
                                        ><SelectItem
                                            v-for="type in fieldTypes"
                                            :key="type.value"
                                            :value="type.value"
                                            >{{ type.label }}</SelectItem
                                        ></SelectContent
                                    ></Select
                                ></Field
                            ><Button
                                variant="ghost"
                                size="icon"
                                title="Supprimer le champ"
                                :disabled="section.fields.length === 1"
                                @click="removeField(section, fieldIndex)"
                                ><Trash2 class="h-4 w-4" /></Button
                            ><Field
                                v-if="
                                    field.field_type === 'integer' || field.field_type === 'decimal'
                                "
                                class="sm:col-span-2"
                                ><FieldLabel>Unité</FieldLabel
                                ><Input v-model="field.unit" placeholder="mmHg, kg..." /></Field
                            ><Field v-if="requiresOptions(field.field_type)" class="sm:col-span-3"
                                ><FieldLabel>Choix</FieldLabel
                                ><Input
                                    v-model="field.options_text"
                                    placeholder="Oui, Non" /></Field
                            ><label class="flex items-center gap-2 self-end pb-2 text-sm"
                                ><Switch v-model="field.is_required" /> Obligatoire</label
                            >
                        </div>
                        <Button variant="outline" size="sm" class="gap-2" @click="addField(section)"
                            ><Plus class="h-4 w-4" /> Ajouter un champ</Button
                        >
                    </section>
                    <Button variant="outline" class="w-full gap-2" @click="addSection"
                        ><Plus class="h-4 w-4" /> Ajouter une section</Button
                    >
                </div>
                <DialogFooter
                    ><Button variant="outline" @click="dialogOpen = false">Annuler</Button
                    ><Button :disabled="submitting" @click="create">{{
                        submitting ? 'Création...' : 'Créer le brouillon'
                    }}</Button></DialogFooter
                ></DialogContent
            ></Dialog
        >
        <Dialog v-model:open="viewDialogOpen">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle>{{ viewedTemplate?.name }}</DialogTitle>
                    <DialogDescription
                        >Modèle {{ statusLabel(viewedTemplate?.status ?? '') }} ·
                        référence de l’unité</DialogDescription
                    >
                </DialogHeader>
                <div v-if="viewedTemplate" class="space-y-5">
                    <p v-if="viewedTemplate.description" class="text-sm text-muted-foreground">
                        {{ viewedTemplate.description }}
                    </p>
                    <section
                        v-for="section in viewedTemplate.sections"
                        :key="section.label"
                        class="rounded-lg border bg-muted/20 p-4 space-y-3"
                    >
                        <div>
                            <h3 class="font-semibold">{{ section.label }}</h3>
                            <p
                                v-if="section.description"
                                class="mt-1 text-sm text-muted-foreground"
                            >
                                {{ section.description }}
                            </p>
                        </div>
                        <div
                            v-for="field in section.fields"
                            :key="field.field_key"
                            class="flex flex-wrap items-start justify-between gap-2 border-t pt-3 text-sm"
                        >
                            <div>
                                <span class="font-medium">{{ field.label }}</span
                                ><span v-if="field.unit" class="text-muted-foreground">
                                    ({{ field.unit }})</span
                                ><span v-if="field.is_required" class="text-destructive"> *</span>
                            </div>
                            <span class="text-xs text-muted-foreground">{{
                                fieldTypes.find((type) => type.value === field.field_type)?.label ??
                                field.field_type
                            }}</span>
                            <div class="w-full mt-2">
                                <Input
                                    v-if="['text', 'integer', 'decimal', 'date', 'time'].includes(field.field_type)"
                                    :type="field.field_type === 'integer' || field.field_type === 'decimal' ? 'number' : field.field_type"
                                    :placeholder="field.field_type === 'text' ? 'Texte court' : field.field_type === 'integer' ? 'Nombre entier' : field.field_type === 'decimal' ? 'Nombre décimal' : field.field_type === 'date' ? 'Date' : 'Heure'"
                                    disabled
                                />
                                <Textarea
                                    v-else-if="field.field_type === 'long_text'"
                                    rows="3"
                                    placeholder="Texte long"
                                    disabled
                                />
                                <Select v-else-if="field.field_type === 'single_choice'" disabled>
                                    <SelectTrigger><SelectValue placeholder="Choix unique" /></SelectTrigger>
                                    <SelectContent>
                                        <SelectItem v-for="option in field.options ?? []" :key="option" :value="option">{{ option }}</SelectItem>
                                    </SelectContent>
                                </Select>
                                <div v-else-if="field.field_type === 'multiple_choice'" class="flex flex-wrap gap-2">
                                    <Badge v-for="option in field.options ?? []" :key="option" variant="outline">{{ option }}</Badge>
                                    <span v-if="!field.options?.length" class="text-xs text-muted-foreground">Choix multiples</span>
                                </div>
                                <div v-else-if="field.field_type === 'boolean'" class="flex items-center gap-2 text-sm text-muted-foreground">
                                    <Switch disabled /> Oui / Non
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </DialogContent>
        </Dialog>
    </AdminWrapper>
</template>
