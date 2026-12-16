<script setup lang="ts">
import PageHeader from '@/components/layout/PageHeader.vue';
import RequestForm from '@/components/forms/RequestForm.vue';
import DecisionPanel from '@/components/requests/DecisionPanel.vue';
import ReceiveButton from '@/components/requests/ReceiveButton.vue';
import RequestItemsTable from '@/components/requests/RequestItemsTable.vue';
import RequestTimeline from '@/components/requests/RequestTimeline.vue';
import Modal from '@/components/ui-kit/Modal.vue';
import StatusBadge from '@/components/ui-kit/StatusBadge.vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';
import { shortDateTime } from '@/lib/format';
import type { InventoryRequestRow, ItemOption, TimelineEntry } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, RotateCcw } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Detail extends InventoryRequestRow {
    reviewer: string | null;
    created_at: string;
    resubmission: { id: number; request_code: string } | null;
    resubmitted_from: { id: number; request_code: string } | null;
    lines: { inventory_item_id: number; quantity: number }[];
}

const props = defineProps<{
    request: Detail;
    branch: string;
    timeline: TimelineEntry[];
    canReview: boolean;
    canReceive: boolean;
    canResubmit: boolean;
    resubmitAction: string;
    items: ItemOption[];
}>();

const resubmitting = ref(false);
const backHref = computed(() => (props.canReview ? '/approval?status=all' : props.resubmitAction === '/encoding' ? '/encoding' : '/inventory-requests'));
const remarks = computed(() => (props.request.status === 'rejected' ? props.request.rejection_reason : props.request.controller_remarks));
const blocked = computed(() => (props.request.resubmission ? `This request was resubmitted as ${props.request.resubmission.request_code}. Decide on the new request instead.` : null));
</script>

<template>
    <Head :title="request.request_code" />

    <AuthenticatedLayout>
        <Link :href="backHref" class="mb-3 inline-flex items-center gap-1 rounded text-sm font-semibold text-emerald-800 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light">
            <ArrowLeft class="h-4 w-4" aria-hidden="true" /> Back to requests
        </Link>

        <PageHeader :title="request.request_code" :subtitle="`Inventory restock request · ${branch}`">
            <StatusBadge :status="request.status" />
            <ReceiveButton v-if="canReceive" :request="request" />
            <button v-if="canResubmit" class="btn btn-primary" @click="resubmitting = true"><RotateCcw class="h-4 w-4" aria-hidden="true" /> Edit and resubmit</button>
        </PageHeader>

        <div v-if="request.status === 'rejected'" class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-red-900" role="status">
            <p class="font-semibold">This request was rejected</p>
            <p class="mt-1">{{ request.rejection_reason }}</p>
            <p v-if="request.resubmission" class="mt-2 text-sm">
                Resubmitted as
                <Link :href="`/requests/${request.resubmission.id}`" class="font-semibold underline">{{ request.resubmission.request_code }}</Link>.
            </p>
            <p v-else-if="canResubmit" class="mt-2 text-sm">You can correct the items and send the request again with <b>Edit and resubmit</b>.</p>
        </div>

        <p v-if="request.resubmitted_from" class="mb-6 text-sm text-slate-700">
            Resubmitted from
            <Link :href="`/requests/${request.resubmitted_from.id}`" class="font-semibold text-emerald-800 underline">{{ request.resubmitted_from.request_code }}</Link>.
        </p>

        <div class="grid gap-6 lg:grid-cols-[3fr_2fr]">
            <div class="space-y-6">
                <section class="card p-5">
                    <h2 class="mb-4 text-lg font-semibold text-slate-900">Request details</h2>
                    <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-2">
                        <div><dt class="text-sm text-slate-600">Requested by</dt><dd class="font-semibold text-slate-900">{{ request.requester }}</dd></div>
                        <div><dt class="text-sm text-slate-600">Branch</dt><dd class="font-semibold text-slate-900">{{ branch }}</dd></div>
                        <div><dt class="text-sm text-slate-600">Submitted</dt><dd class="font-semibold text-slate-900">{{ shortDateTime(request.created_at) }}</dd></div>
                        <div><dt class="text-sm text-slate-600">Reviewed</dt><dd class="font-semibold text-slate-900">{{ request.reviewed_at ? `${shortDateTime(request.reviewed_at)} by ${request.reviewer ?? 'Controller'}` : 'Not reviewed yet' }}</dd></div>
                        <div v-if="request.approved_at"><dt class="text-sm text-slate-600">Received</dt><dd class="font-semibold text-slate-900">{{ request.received_at ? `${shortDateTime(request.received_at)}${request.receiver ? ` by ${request.receiver}` : ''}` : 'Not received yet' }}</dd></div>
                    </dl>
                    <p v-if="request.notes" class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-3 text-slate-800"><b>Notes:</b> {{ request.notes }}</p>
                    <p v-if="(request.status === 'approved' || request.status === 'received') && remarks" class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-emerald-900"><b>Controller remarks:</b> {{ remarks }}</p>

                    <RequestItemsTable class="mt-5" :request="request" />
                </section>

                <DecisionPanel v-if="canReview && !request.approved_at" :request="request" :blocked-reason="blocked" />
            </div>

            <section class="card h-fit p-5">
                <h2 class="mb-4 text-lg font-semibold text-slate-900">Timeline</h2>
                <RequestTimeline :entries="timeline" />
            </section>
        </div>

        <Modal v-model:open="resubmitting" title="Edit and resubmit" :description="`A new request will be created from ${request.request_code} and sent for approval.`" wide>
            <RequestForm :items="items" :action="resubmitAction" submit-label="Resubmit for Approval" :initial-lines="request.lines" :initial-notes="request.notes ?? ''" :resubmit-of="request.id" @saved="resubmitting = false" />
        </Modal>
    </AuthenticatedLayout>
</template>
