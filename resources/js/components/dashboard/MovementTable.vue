<script setup lang="ts">
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import MovementType from '@/components/ui-kit/MovementType.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import { shortDateTime } from '@/lib/format';
import type { StockMovement } from '@/types';
import { ArrowRightLeft } from 'lucide-vue-next';

defineProps<{ rows: StockMovement[] }>();
</script>

<template>
    <TableCard title="Recent Inventory Movement" subtitle="Latest stock in, stock out and request deliveries across all branches">
        <table v-if="rows.length" class="data-table">
            <caption class="sr-only">Recent inventory movement</caption>
            <thead>
                <tr>
                    <th scope="col">When</th>
                    <th scope="col">Item</th>
                    <th scope="col">Type</th>
                    <th scope="col" class="num">Quantity</th>
                    <th scope="col">By</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="m in rows" :key="m.id">
                    <td class="whitespace-nowrap text-slate-700">{{ shortDateTime(m.created_at) }}</td>
                    <td><p class="font-semibold text-slate-900">{{ m.item }}</p><p class="text-xs text-slate-600">{{ m.branch ?? 'No branch' }}</p></td>
                    <td><MovementType :type="m.type" /></td>
                    <td :class="['num font-semibold', m.type === 'stock_out' ? 'text-slate-900' : 'text-emerald-800']">
                        {{ m.type === 'stock_out' ? '−' : '+' }}{{ m.quantity }} {{ m.unit }}
                    </td>
                    <td class="text-slate-700">{{ m.user }}</td>
                </tr>
            </tbody>
        </table>
        <EmptyState v-else title="No movement recorded yet" text="Stock in, stock out and received requests will be logged here." :icon="ArrowRightLeft" />
    </TableCard>
</template>
