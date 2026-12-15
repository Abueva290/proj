<script setup lang="ts">
import type { InventoryRequestRow } from '@/types';
import RequestItemsTable from '@/components/requests/RequestItemsTable.vue';
import Modal from '@/components/ui-kit/Modal.vue';
import StatusBadge from '@/components/ui-kit/StatusBadge.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{ request: InventoryRequestRow | null; hideItems?: boolean }>();
defineEmits<{ close: [] }>();
</script>

<template>
    <Modal :open="!!request" :title="request?.request_code ?? ''" wide @update:open="(v) => !v && $emit('close')">
        <div v-if="request" class="space-y-4 text-sm">
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-slate-700">
                <StatusBadge :status="request.status" />
                <span>Branch: <b class="text-slate-900">{{ request.branch }}</b></span>
                <span>Date: <b class="text-slate-900">{{ request.date }}</b></span>
                <span v-if="request.requester">Requested by: <b class="text-slate-900">{{ request.requester }}</b></span>
            </div>

            <RequestItemsTable v-if="!hideItems" :request="request" />

            <p v-if="request.notes" class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-slate-800"><b>Notes:</b> {{ request.notes }}</p>
            <p v-if="request.status === 'approved' && request.controller_remarks" class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-emerald-900"><b>Controller remarks:</b> {{ request.controller_remarks }}</p>
            <p v-if="request.rejection_reason" class="rounded-lg border border-red-200 bg-red-50 p-3 text-red-900"><b>Rejected:</b> {{ request.rejection_reason }}</p>

            <Link :href="`/requests/${request.id}`" class="inline-block rounded text-sm font-semibold text-emerald-800 underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light">Open full details and timeline</Link>

            <slot name="actions" :request="request" />
        </div>
    </Modal>
</template>
