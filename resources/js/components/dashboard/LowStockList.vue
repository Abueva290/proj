<script setup lang="ts">
import BranchLocation from '@/components/ui-kit/BranchLocation.vue';
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import StatusBadge from '@/components/ui-kit/StatusBadge.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import { Link } from '@inertiajs/vue3';
import { CheckCircle2 } from 'lucide-vue-next';

defineProps<{ items: { id: number; name: string; branch: string | null; location: string | null; qty_on_hand: number; unit: string; status: string }[] }>();
</script>

<template>
    <TableCard title="Needs Restocking" subtitle="Lowest stock first">
        <table v-if="items.length" class="data-table">
            <caption class="sr-only">Items that need restocking</caption>
            <thead>
                <tr><th scope="col">Item</th><th scope="col">Branch / location</th><th scope="col" class="num">On hand</th><th scope="col">Status</th></tr>
            </thead>
            <tbody>
                <tr v-for="i in items" :key="i.id">
                    <td class="font-semibold text-slate-900">{{ i.name }}</td>
                    <td><BranchLocation :branch="i.branch" :location="i.location" /></td>
                    <td class="num text-slate-800">{{ i.qty_on_hand }} {{ i.unit }}</td>
                    <td><StatusBadge :status="i.status" /></td>
                </tr>
            </tbody>
        </table>
        <EmptyState v-else title="Everything is stocked" text="No item is at or below its reorder level." :icon="CheckCircle2" />
        <template #footer><Link href="/inventory-records?status=restock" class="font-semibold text-emerald-800 hover:underline">Open inventory records</Link></template>
    </TableCard>
</template>
