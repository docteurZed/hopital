import { ref } from 'vue'
import type { Settings } from '@/types'

const mockSettings: Settings[] = [
    {
        id: 1,
        group: 'general',
        key: 'app_name',
        value: 'CMS St Augustin',
        type: 'string',
        label: 'Nom de l\'établissement',
        description: 'Affiché dans l\'en-tête et les documents générés.',
        is_public: true,
    },
    {
        id: 2,
        group: 'general',
        key: 'app_timezone',
        value: 'Africa/Lome',
        type: 'string',
        label: 'Fuseau horaire',
        description: null,
        is_public: false,
    },
    {
        id: 3,
        group: 'general',
        key: 'maintenance_mode',
        value: '0',
        type: 'boolean',
        label: 'Mode maintenance',
        description: 'Bloque l\'accès à l\'application pour les utilisateurs non-admin.',
        is_public: false,
    },
    {
        id: 4,
        group: 'matricule',
        key: 'matricule_prefix_staff',
        value: 'STAFF',
        type: 'string',
        label: 'Préfixe matricule personnel',
        description: null,
        is_public: false,
    },
    {
        id: 5,
        group: 'matricule',
        key: 'matricule_padding',
        value: '4',
        type: 'integer',
        label: 'Nombre de chiffres (matricule)',
        description: 'Ex: 4 → 0001',
        is_public: false,
    },
    {
        id: 6,
        group: 'facturation',
        key: 'default_currency',
        value: 'XOF',
        type: 'string',
        label: 'Devise par défaut',
        description: null,
        is_public: true,
    },
    {
        id: 7,
        group: 'facturation',
        key: 'auto_invoice_numbering',
        value: '1',
        type: 'boolean',
        label: 'Numérotation automatique des factures',
        description: null,
        is_public: false,
    },
]

export function useSettings() {
    const settings = ref<Settings[]>(mockSettings)
    const loading = ref(false)
    const validationErrors = ref<Record<string, string[]>>({})

    async function fetchSettings() {
        // TEMPORAIRE — no-op en mode mock, backend pas encore prêt
    }

    async function updateSetting(id: number, payload: { value: string | null }) {
        const target = settings.value.find((s) => s.id === id)
        if (target) target.value = payload.value
    }

    return {
        settings,
        loading,
        fetchSettings,
        updateSetting,
        validationErrors,
    }
}