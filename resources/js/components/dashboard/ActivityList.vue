<script setup lang="ts">
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import MovementType from '@/components/ui-kit/MovementType.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import { daysAgo } from '@/lib/format';
import type { StockMovement } from '@/types';
import { History } from 'lucide-vue-next';

defineProps<{ entries: StockMovement[] }>();
</script>

<template>
    <TableCard title="My Stock Activity" subtitle="Your latest stock in / out entries">
        <table v-if="entries.length" class="data-table">
            <caption class="sr-only">Your latest stock entries</caption>
            <thead>
                <tr><th scope="col">Item</th><th scope="col">Type</th><th scope="col" class="num">Quantity</th></tr>
            </thead>
            <tbody>
                <tr v-for="a in entries" :key="a.id">
                    <td><p class="font-semibold text-slate-900">{{ a.item }}</p><p class="text-xs text-slate-600">{{ a.branch ?? 'No branch' }} · {{ daysAgo(a.created_at) }}</p></td>
                    <td><MovementType :type="a.type" /></td>
                    <td class="num font-semibold text-slate-900">{{ a.type === 'stock_out' ? '−' : '+' }}{{ a.quantity }} {{ a.unit }}</td>
                </tr>
            </tbody>
        </table>
        <EmptyState v-else title="No stock activity" text="Deliveries and usage you record will appear here." :icon="History" />
    </TableCard>
</template>
