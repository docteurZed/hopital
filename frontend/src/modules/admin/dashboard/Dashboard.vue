<script setup lang="ts">
import { AdminWrapper } from '../components'
import { useRouter } from 'vue-router'
import { ref, onMounted, computed } from 'vue'

import {
    FolderOpen,
    Users,
    CreditCard,
    MessageSquare,
    ArrowRight,
    RefreshCw,
    BookOpen,
    FileText,
    FlaskConical,
    File,
} from 'lucide-vue-next'

import { Button } from '@/components'
import { DashboardService } from '@/services'

const router = useRouter()

const animatedIn = ref(false)
const loading = ref(false)
</script>

<template>
    <AdminWrapper title="Tableau de bord">
        <template #actions>
            <Button variant="outline" :disabled="loading">
                <RefreshCw class="w-4 h-4" :class="{ 'animate-spin': loading }" />
                Actualiser
            </Button>
        </template>
    </AdminWrapper>
</template>
