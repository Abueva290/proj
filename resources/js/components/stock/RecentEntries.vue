<script setup lang="ts">
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import { num, peso, shortDateTime } from '@/lib/format';
import type { StockTransactionRow } from '@/types';

defineProps<{ title: string; entries: StockTransactionRow[]; direction: 'in' | 'out' }>();
</script>

<template>
    <TableCard :title="title">
        <table v-if="entries.length" class="data-table">
            <caption class="sr-only">{{ title }}</caption>
            <thead>
                <tr>
                    <th scope="col">Item</th>
                    <th scope="col" class="num">Quantity</th>
                    <th scope="col" class="num">Unit price</th>
                    <th scope="col" class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="t in entries" :key="t.id">
                    <td>
                        <p class="font-semibold text-slate-900">{{ t.item }}</p>
                        <p class="text-xs text-slate-600">{{ t.branch ?? 'No branch' }} · {{ shortDateTime(t.created_at) }} · {{ t.user }}</p>
                        <p v-if="t.supplier" class="text-xs text-slate-600">From {{ t.supplier }}</p>
                        <p v-if="t.notes" class="text-xs text-slate-600">{{ t.notes }}</p>
                    </td>
                    <td class="num text-slate-800">{{ direction === 'in' ? '+' : '−' }}{{ num(t.quantity) }} {{ t.unit }}</td>
                    <td class="num text-slate-700">{{ peso(t.unit_price) }}</td>
                    <td class="num font-semibold text-slate-900">{{ peso(t.amount) }}</td>
                </tr>
            </tbody>
        </table>
        <EmptyState v-else title="No entries yet" text="Entries you save will be listed here." />
    </TableCard>
</template>
