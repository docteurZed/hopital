<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command'
import { PopoverContent } from '@/components/ui/popover'
import { PopoverClose } from 'reka-ui'
import { Check } from 'lucide-vue-next'

interface Option {
    value: string | number
    label: string
    group?: string
    disabled?: boolean
}

const props = withDefaults(
    defineProps<{
        options: Option[]
        modelValue: string | number | (string | number)[]
        multiple?: boolean
        searchable?: boolean
        remoteSearch?: boolean
        searchPlaceholder?: string
    }>(),
    {
        searchable: false,
        searchPlaceholder: 'Rechercher...'
        , remoteSearch: false
    }
)

const emit = defineEmits<{
    (e: 'update:modelValue', value: any): void
    (e: 'search', value: string): void
}>()

const search = ref('')

function normalize(text: string) {
    return text
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/œ/g, 'oe')
        .replace(/æ/g, 'ae')
        .replace(/[-_']/g, '')
        .replace(/\s+/g, '')
        .trim()
        .toLowerCase()
}

function isSelected(value: string | number) {
    if (props.multiple) {
        return (
            Array.isArray(props.modelValue) &&
            props.modelValue.includes(value)
        )
    }

    return props.modelValue === value
}

function toggleValue(value: string | number) {
    if (props.multiple) {
        const current = Array.isArray(props.modelValue)
            ? [...props.modelValue]
            : []

        const index = current.indexOf(value)

        if (index > -1) {
            current.splice(index, 1)
        } else {
            current.push(value)
        }

        emit('update:modelValue', current)
        return
    }

    emit('update:modelValue', value)
}

const filteredOptions = computed(() => {
    const term = normalize(search.value)

    if (!term) return props.options

    return props.options.filter(option =>
        normalize(
            `${option.label} ${option.group ?? ''}`
        ).includes(term)
    )
})

const sortedOptions = computed(() => {
    if (!props.multiple) {
        return filteredOptions.value
    }

    return [...filteredOptions.value].sort((a, b) => {
        const aSelected = isSelected(a.value)
        const bSelected = isSelected(b.value)

        if (aSelected === bSelected) return 0

        return aSelected ? -1 : 1
    })
})

const groupedOptions = computed(() => {
    return sortedOptions.value.reduce(
        (groups, option) => {
            const key = option.group ?? ''

            if (!groups[key]) {
                groups[key] = []
            }

            groups[key].push(option)

            return groups
        },
        {} as Record<string, Option[]>
    )
})

watch(
    () => props.modelValue,
    () => {
        search.value = ''
    }
)

watch(search, (value) => {
    if (props.remoteSearch) emit('search', value)
})
</script>

<template>
    <PopoverContent class="w-full p-0">
        <Command>
            <CommandInput v-if="searchable" v-model="search" :placeholder="searchPlaceholder" />

            <CommandList class="max-h-72 overflow-y-auto">
                <template v-if="props.options.length === 0">
                    <div class="py-6 text-center text-sm text-muted-foreground">
                        Aucune option disponible.
                    </div>
                </template>

                <template v-else>
                    <CommandEmpty>
                        Aucun résultat.
                    </CommandEmpty>

                    <template v-for="(options, group) in groupedOptions" :key="group">
                        <CommandGroup :heading="group || undefined">
                            <template v-for="option in options" :key="option.value">
                                <CommandItem v-if="multiple" :value="option.label" :disabled="option.disabled" @select="() => toggleValue(option.value)">
                                    <Check class="mr-2 h-4 w-4" :class="isSelected(option.value) ? 'opacity-100' : 'opacity-0'" />

                                    <slot name="option" :option="option">
                                        {{ option.label }}
                                    </slot>
                                </CommandItem>
                                <PopoverClose v-else as-child>
                                    <CommandItem :value="option.label" :disabled="option.disabled" @select="() => toggleValue(option.value)">
                                        <Check class="mr-2 h-4 w-4" :class="isSelected(option.value) ? 'opacity-100' : 'opacity-0'" />

                                        <slot name="option" :option="option">
                                            {{ option.label }}
                                        </slot>
                                    </CommandItem>
                                </PopoverClose>
                            </template>
                        </CommandGroup>
                    </template>
                </template>
            </CommandList>
        </Command>
    </PopoverContent>
</template>