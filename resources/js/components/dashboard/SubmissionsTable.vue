<script setup lang="ts">
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import StatusBadge from '@/components/ui-kit/StatusBadge.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import type { InventoryRequestRow } from '@/types';
import { Link } from '@inertiajs/vue3';
import { ClipboardCheck } from 'lucide-vue-next';

defineProps<{ rows: InventoryRequestRow[] }>();
defineEmits<{ (e: 'view', row: InventoryRequestRow): void; (e: 'new-entry'): void }>();
</script>

<template>
    <TableCard title="Recent Submissions" subtitle="Requests you have encoded, newest first">
        <template #actions>
            <Link href="/encoding" class="btn btn-secondary btn-sm">Open Encoding</Link>
        </template>
        <table v-if="rows.length" class="data-table">
            <caption class="sr-only">Your recent submissions</caption>
            <thead>
                <tr>
                    <th scope="col">Request</th>
                    <th scope="col">Branch</th>
                    <th scope="col">Date</th>
                    <th scope="col" class="num">Items</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-right"><span class="sr-only">Action</span></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="r in rows" :key="r.id">
                    <td class="font-semibold text-slate-900">{{ r.request_code }}</td>
                    <td class="text-slate-800">{{ r.branch }}</td>
                    <td class="text-slate-700">{{ r.date }}</td>
                    <td class="num text-slate-800">{{ r.items_count }}</td>
                    <td><StatusBadge :status="r.status" /></td>
                    <td class="text-right"><button class="btn btn-secondary btn-sm" @click="$emit('view', r)">View</button></td>
                </tr>
            </tbody>
        </table>
        <EmptyState v-else title="No submissions yet" text="Encode your first request and it will show up here with its live status." :icon="ClipboardCheck">
            <button class="btn btn-primary" @click="$emit('new-entry')">New Entry</button>
        </EmptyState>
    </TableCard>
</template>
