import { computed } from 'vue'
import { useAccessControl } from './useAccessControl'
import { useUnits } from './useUnits'

export function useUserEditorData() {
    const { activeUnits, fetchActiveUnits } = useUnits()
    const { roles, permissions, loading, error, fetchAccessData } = useAccessControl()

    const unitOptions = computed(() =>
        (activeUnits.value ?? []).map((unit: any) => ({
            id: unit.id,
            name: unit.name,
            type: unit.type,
        })),
    )

    async function loadDependencies() {
        await Promise.all([fetchActiveUnits(), fetchAccessData()])
    }

    return {
        roles,
        permissions,
        loading,
        error,
        unitOptions,
        loadDependencies,
    }
}
