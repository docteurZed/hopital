<script setup lang="ts">
import { onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { AdminServerPagination, AdminWrapper } from '../components'
import { Badge, Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components'
import { usePatientFlow } from '@/composables'
import { ORDER_V2_TYPE_LABELS } from '@/types'
import { formatDate } from '@/lib/utils'

const router = useRouter()
const { orders, fetchOrders, ordersMeta } = usePatientFlow()

function openVisit(orderId: number, visitId: number) {
    router.push({ name: 'admin.visits.view', params: { id: visitId }, query: { order_id: orderId } })
}

function changePage(page: number) {
    fetchOrders({ page })
}

onMounted(async () => {
    await fetchOrders()
})
</script>

<template>
    <AdminWrapper title="Orders">
        <div class="rounded-2xl border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Référence</TableHead>
                        <TableHead>Visite</TableHead>
                        <TableHead>Type</TableHead>
                        <TableHead>Priorité</TableHead>
                        <TableHead>Statut</TableHead>
                        <TableHead>Créé le</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="order in orders" :key="order.id" class="cursor-pointer" @click="openVisit(order.id, order.visit_id)">
                        <TableCell class="font-medium">{{ order.reference }}</TableCell>
                        <TableCell>#{{ order.visit_id }}</TableCell>
                        <TableCell>{{ ORDER_V2_TYPE_LABELS[order.type] }}</TableCell>
                        <TableCell>
                            <Badge variant="outline">{{ order.priority }}</Badge>
                        </TableCell>
                        <TableCell>
                            <Badge variant="outline">{{ order.status }}</Badge>
                        </TableCell>
                        <TableCell>{{ formatDate(order.created_at, true) }}</TableCell>
                    </TableRow>
                    <TableRow v-if="orders.length === 0">
                        <TableCell colspan="6" class="text-center text-muted-foreground py-8">Aucun ordre trouvé.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <AdminServerPagination :meta="ordersMeta" @change="changePage" />
    </AdminWrapper>
</template>
