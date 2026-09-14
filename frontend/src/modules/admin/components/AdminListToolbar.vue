<script setup lang="ts">
import { Input, Button } from '@/components'
import { useAuthStore } from '@/stores'
import { Plus, Search, X } from 'lucide-vue-next'

const auth = useAuthStore()
const search = defineModel<string>('search', { default: '' })

defineProps<{
    placeholder?: string
    actionLabel?: string
    permission?: string
    actionsClass?: string
}>()

const emit = defineEmits<{
    action: []
    search: []
    clear: []
}>()

function clearSearch() {
    search.value = ''
    emit('clear')
}
</script>

<template>
    <div class="flex flex-col sm:flex-row sm:items-center gap-3 w-full">
        <div class="relative sm:max-w-xs w-full">
            <Input
                v-model="search"
                :placeholder="placeholder ?? 'Rechercher...'"
                class="h-10 pr-32"
                @keydown.enter="emit('search')"
            />

            <button
                v-if="search"
                type="button"
                class="absolute right-10 top-1/2 z-10 flex h-5 w-5 -translate-y-1/2 items-center justify-center text-foreground hover:text-foreground transition-colors cursor-pointer"
                aria-label="Vider la recherche"
                @click="clearSearch"
            >
                <X class="w-4 h-4" />
            </button>

            <button
                type="button"
                class="absolute right-1 top-1/2 -translate-y-1/2 px-2 text-xs bg-primary text-white hover:bg-primary/90 rounded-md py-2 cursor-pointer transition-colors"
                @click="emit('search')"
            >
                <Search class="w-4 h-4" />
            </button>
        </div>

        <div class="flex items-center gap-3" :class="actionsClass ?? 'ml-auto'">
            <slot />

            <template v-if="permission">
                <Button
                    v-if="actionLabel && auth.can(permission)"
                    class="gap-2 shrink-0 text-white"
                    @click="emit('action')"
                >
                    <Plus class="w-4 h-4" />
                    {{ actionLabel }}
                </Button>
            </template>
        </div>
    </div>
</template>
