<script setup lang="ts">
import { computed } from 'vue'
import { Button, Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components'
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'

const props = withDefaults(
    defineProps<{
        total?: number
        currentPage?: number
        lastPage?: number
        perPage?: number
        perPageOptions?: number[]
    }>(),
    {
        total: 0,
        currentPage: 1,
        lastPage: 1,
        perPage: 10,
        perPageOptions: () => [10, 25, 50],
    },
)

const emit = defineEmits<{
    pageChange: [page: number]
    perPageChange: [perPage: number]
}>()

const visiblePages = computed(() => {
    const total = props.lastPage
    const cur = props.currentPage
    if (total <= 5) return Array.from({ length: total }, (_, i) => i + 1)

    const pages: (number | '...')[] = [1]
    if (cur > 3) pages.push('...')
    for (let p = Math.max(2, cur - 1); p <= Math.min(total - 1, cur + 1); p += 1) pages.push(p)
    if (cur < total - 2) pages.push('...')
    pages.push(total)
    return pages
})
</script>

<template>
    <div v-if="total > 0" class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 mt-1 text-sm text-muted-foreground">
        <div class="flex items-center gap-3">
            <p>{{ total }} resultat{{ total > 1 ? 's' : '' }}</p>
            <Select :model-value="perPage" @update:model-value="(value) => emit('perPageChange', Number(value))">
                <SelectTrigger class="h-8 w-20 text-xs">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem v-for="option in perPageOptions" :key="option" :value="option">
                        {{ option }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <span class="text-xs">par page · {{ currentPage }}/{{ lastPage }}</span>
        </div>

        <div class="flex items-center gap-1">
            <Button variant="outline" size="icon" class="h-8 w-8" :disabled="currentPage === 1" @click="emit('pageChange', currentPage - 1)">
                <ChevronLeft class="w-3.5 h-3.5" />
            </Button>
            <template v-for="page in visiblePages" :key="String(page)">
                <span v-if="page === '...'" class="px-2 text-muted-foreground text-xs">…</span>
                <Button v-else :variant="currentPage === page ? 'default' : 'outline'" size="icon" class="h-8 w-8 text-xs" @click="emit('pageChange', Number(page))">
                    {{ page }}
                </Button>
            </template>
            <Button variant="outline" size="icon" class="h-8 w-8" :disabled="currentPage === lastPage" @click="emit('pageChange', currentPage + 1)">
                <ChevronRight class="w-3.5 h-3.5" />
            </Button>
        </div>
    </div>
</template>
