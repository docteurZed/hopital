<script setup lang="ts">
import { nextTick, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { ChevronDown } from 'lucide-vue-next'
import { useAuthStore } from '@/stores'

interface NavItem {
    type?: 'item'
    name: string
    routeName: string
    icon: any
    permission?: string | string[]
}

type NavEntry = NavItem | {
    type: 'group'
    key: string
    name: string
    items: NavEntry[]
}

const props = withDefaults(
    defineProps<{
        entry: NavEntry
        sidebarOpen: boolean
        openGroups: Record<string, boolean>
        depth?: number
    }>(),
    { depth: 0 },
)

const emit = defineEmits<{
    navigate: [routeName: string]
}>()

const route = useRoute()
const auth = useAuthStore()
const activeNavItem = ref<HTMLElement | null>(null)

function hasPermission(permission?: string | string[]) {
    if (!permission) return true
    if (Array.isArray(permission)) return auth.hasAny(permission)
    return auth.can(permission)
}

function isGroup(entry: NavEntry): entry is Extract<NavEntry, { type: 'group' }> {
    return entry.type === 'group'
}

function isVisible(entry: NavEntry): boolean {
    if (!isGroup(entry)) return hasPermission(entry.permission)
    return entry.items.some(isVisible)
}

function containsRoute(entry: NavEntry, routeName: string | symbol | undefined): boolean {
    if (!routeName) return false
    if (!isGroup(entry)) return entry.routeName === routeName
    return entry.items.some((item) => containsRoute(item, routeName))
}

function isActive(entry: NavEntry) {
    return !isGroup(entry) && entry.routeName === route.name
}

function toggleGroup(key: string) {
    props.openGroups[key] = !props.openGroups[key]
}

function navigate(routeName: string) {
    emit('navigate', routeName)
}

function setActiveNavItem(element: any) {
    activeNavItem.value = element instanceof HTMLElement ? element : null
}

watch(
    () => route.name,
    async (routeName) => {
        if (!isGroup(props.entry)) {
            if (!isActive(props.entry)) return
            await nextTick()
            activeNavItem.value?.scrollIntoView({ behavior: 'smooth', block: 'nearest' })
            return
        }

        if (!containsRoute(props.entry, routeName)) return

        props.entry.items.forEach((item) => {
            if (isGroup(item) && containsRoute(item, routeName)) {
                props.openGroups[item.key] = true
            }
        })

        await nextTick()
        activeNavItem.value?.scrollIntoView({ behavior: 'smooth', block: 'nearest' })
    },
    { immediate: true },
)
</script>

<template>
    <div v-if="isVisible(entry)" :class="depth > 0 ? 'ml-2 border-l border-border/60 pl-2' : ''">
        <button
            v-if="!isGroup(entry)"
            :ref="isActive(entry) ? setActiveNavItem : undefined"
            class="w-full flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-all duration-200 group relative cursor-pointer"
            :class="[
                isActive(entry)
                    ? 'bg-primary/10 text-primary shadow-inner'
                    : 'text-muted-foreground hover:bg-card/40 hover:text-foreground',
                !sidebarOpen ? 'justify-center' : '',
            ]"
            @click="navigate(entry.routeName)"
        >
            <div
                v-if="isActive(entry)"
                class="absolute left-0 top-1/2 -translate-y-1/2 w-0.5 h-5 bg-primary rounded-r-full"
            />
            <div class="relative flex-shrink-0">
                <component :is="entry.icon" class="w-4 h-4" />
            </div>
            <template v-if="sidebarOpen">
                <span class="truncate">{{ entry.name }}</span>
            </template>
            <div
                v-if="!sidebarOpen"
                class="absolute left-full ml-3 px-2.5 py-1.5 bg-primary text-white text-xs font-medium rounded-lg border border-border whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none z-60 shadow-xl"
            >
                {{ entry.name }}
                <div
                    class="absolute left-0 top-1/2 -translate-y-1/2 -translate-x-1 w-2 h-2 bg-primary border-l border-b border-border rotate-45"
                />
            </div>
        </button>

        <template v-else>
            <button
                v-if="sidebarOpen"
                class="w-full flex items-center justify-between px-3 py-1.5 text-[11px] font-bold uppercase tracking-wide text-muted-foreground/70 hover:text-foreground transition-colors cursor-pointer select-none"
                @click="toggleGroup(entry.key)"
            >
                <span class="truncate text-secondary">{{ entry.name }}</span>
                <ChevronDown
                    class="w-3.5 h-3.5 flex-shrink-0 transition-transform duration-300 ease-in-out"
                    :class="openGroups[entry.key] ? 'rotate-0' : '-rotate-90'"
                />
            </button>

            <div
                class="grid transition-[grid-template-rows] duration-300 ease-in-out"
                :class="
                    (sidebarOpen ? openGroups[entry.key] : true)
                        ? 'grid-rows-[1fr]'
                        : 'grid-rows-[0fr]'
                "
            >
                <div class="overflow-hidden">
                    <div class="space-y-1 pt-1">
                        <SidebarNavEntry
                            v-for="item in entry.items"
                            :key="isGroup(item) ? item.key : item.routeName"
                            :entry="item"
                            :sidebar-open="sidebarOpen"
                            :open-groups="openGroups"
                            :depth="depth + 1"
                            @navigate="navigate"
                        />
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>
