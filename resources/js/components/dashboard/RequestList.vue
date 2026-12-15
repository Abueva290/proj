<script setup lang="ts">
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import StatusBadge from '@/components/ui-kit/StatusBadge.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import type { InventoryRequestRow } from '@/types';
import { Link } from '@inertiajs/vue3';
import { PackageCheck } from 'lucide-vue-next';

defineProps<{ rows: InventoryRequestRow[] }>();
defineEmits<{ (e: 'view', row: InventoryRequestRow): void }>();
</script>

<template>
    <TableCard title="My Requests" subtitle="Your latest requests and their status">
        <template #actions><Link href="/inventory-requests" class="btn btn-secondary btn-sm">View all</Link></template>
        <table v-if="rows.length" class="data-table">
            <caption class="sr-only">Your latest requests</caption>
            <thead>
                <tr><th scope="col">Request</th><th scope="col" class="num">Items</th><th scope="col">Status</th><th scope="col" class="text-right">Action</th></tr>
            </thead>
            <tbody>
                <tr v-for="r in rows" :key="r.id">
                    <td><p class="font-semibold text-slate-900">{{ r.request_code }}</p><p class="text-xs text-slate-600">{{ r.branch }} · {{ r.date }}</p></td>
                    <td class="num text-slate-800">{{ r.items_count }}</td>
                    <td><StatusBadge :status="r.status" /></td>
                    <td class="text-right"><button class="btn btn-secondary btn-sm" :aria-label="`View ${r.request_code}`" @click="$emit('view', r)">View</button></td>
                </tr>
            </tbody>
        </table>
        <EmptyState v-else title="No requests yet" text="Request more stock when items run low." :icon="PackageCheck">
            <Link href="/inventory-requests" class="btn btn-primary">New Request</Link>
        </EmptyState>
    </TableCard>
</template>
