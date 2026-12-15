<script setup lang="ts">
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import Modal from '@/components/ui-kit/Modal.vue';
import ReviewModal from '@/components/requests/ReviewModal.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import { daysSince } from '@/lib/format';
import type { InventoryRequestRow } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { CheckCheck, ClipboardCheck, LoaderCircle, Search, XCircle } from 'lucide-vue-next';
import { computed, ref, watch, watchEffect } from 'vue';

const props = defineProps<{ queue: InventoryRequestRow[]; pending: number }>();

const search = ref('');
const sort = ref<'oldest' | 'newest'>('oldest');

const rows = computed(() => {
    const term = search.value.trim().toLowerCase();
    const list = props.queue.filter((r) => !term || r.request_code.toLowerCase().includes(term) || (r.requester ?? '').toLowerCase().includes(term));
    return sort.value === 'oldest' ? list : [...list].reverse();
});

const selectedIds = ref<number[]>([]);
const allBox = ref<HTMLInputElement | null>(null);
const allSelected = computed(() => rows.value.length > 0 && rows.value.every((r) => selectedIds.value.includes(r.id)));

watchEffect(() => {
    if (allBox.value) allBox.value.indeterminate = selectedIds.value.length > 0 && !allSelected.value;
});
watch(
    () => props.queue,
    (q) => (selectedIds.value = selectedIds.value.filter((id) => q.some((r) => r.id === id))),
);

function toggleAll(checked: boolean) {
    const visible = rows.value.map((r) => r.id);
    selectedIds.value = checked ? [...new Set([...selectedIds.value, ...visible])] : selectedIds.value.filter((id) => !visible.includes(id));
}

const review = ref<{ request: InventoryRequestRow; intent: 'approve' | 'reject' | null } | null>(null);
const open = (request: InventoryRequestRow, intent: 'approve' | 'reject' | null = null) => (review.value = { request, intent });

const bulk = ref<'approve' | 'reject' | null>(null);
const bulkBusy = ref(false);
const bulkReject = useForm({ reason: '' });

function confirmBulkApprove() {
    bulkBusy.value = true;
    router.post('/approval/bulk/approve', { ids: selectedIds.value }, {
        preserveScroll: true,
        onSuccess: () => ((bulk.value = null), (selectedIds.value = [])),
        onFinish: () => (bulkBusy.value = false),
    });
}

function confirmBulkReject() {
    bulkReject.transform((d) => ({ ...d, ids: selectedIds.value })).post('/approval/bulk/reject', {
        preserveScroll: true,
        onSuccess: () => ((bulk.value = null), (selectedIds.value = []), bulkReject.reset()),
    });
}

const waiting = (r: InventoryRequestRow) => daysSince(r.date);
const waitLabel = (r: InventoryRequestRow) => (waiting(r) === 0 ? 'Today' : `${waiting(r)}d`);
</script>

<template>
    <TableCard title="Approval Queue" subtitle="Oldest requests first. Select several to decide in one go.">
        <template #toolbar>
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative min-w-52 flex-1">
                    <label for="queue-search" class="sr-only">Search requests</label>
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                    <input id="queue-search" v-model="search" type="search" placeholder="Search by request ID or requester" class="field-sm w-full pl-9" />
                </div>
                <div>
                    <label for="queue-sort" class="sr-only">Sort</label>
                    <select id="queue-sort" v-model="sort" class="field-sm">
                        <option value="oldest">Oldest first</option>
                        <option value="newest">Newest first</option>
                    </select>
                </div>
            </div>

            <div v-if="selectedIds.length" class="mt-3 flex flex-wrap items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2" role="region" aria-label="Bulk actions">
                <span class="mr-auto text-sm font-semibold text-emerald-900">{{ selectedIds.length }} selected</span>
                <button class="btn btn-success btn-sm" @click="bulk = 'approve'"><CheckCheck class="h-4 w-4" /> Approve selected</button>
                <button class="btn btn-danger btn-sm" @click="bulk = 'reject'"><XCircle class="h-4 w-4" /> Reject selected</button>
                <button class="btn btn-secondary btn-sm" @click="selectedIds = []">Clear</button>
            </div>
        </template>

        <table v-if="rows.length" class="data-table">
            <caption class="sr-only">Pending inventory requests</caption>
            <thead>
                <tr>
                    <th scope="col" class="w-10">
                        <input ref="allBox" type="checkbox" class="h-4 w-4 rounded border-slate-400 accent-emerald-700" aria-label="Select all visible requests" :checked="allSelected" @change="toggleAll(($event.target as HTMLInputElement).checked)" />
                    </th>
                    <th scope="col">Request</th>
                    <th scope="col">Branch</th>
                    <th scope="col">Requested by</th>
                    <th scope="col" class="num">Items / Qty</th>
                    <th scope="col">Waiting</th>
                    <th scope="col" class="text-right">Decision</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="r in rows" :key="r.id" :class="selectedIds.includes(r.id) ? 'bg-emerald-50/60' : ''">
                    <td>
                        <input v-model="selectedIds" type="checkbox" :value="r.id" class="h-4 w-4 rounded border-slate-400 accent-emerald-700" :aria-label="`Select ${r.request_code}`" />
                    </td>
                    <td>
                        <button class="whitespace-nowrap font-semibold text-slate-900 underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light" @click="open(r)">{{ r.request_code }}</button>
                        <p class="whitespace-nowrap text-xs text-slate-600">{{ r.date }}</p>
                    </td>
                    <td class="font-medium text-slate-900">{{ r.branch }}</td>
                    <td class="text-slate-800">{{ r.requester }}</td>
                    <td class="num text-slate-800">{{ r.items_count }} / {{ r.total_qty }}</td>
                    <td><span :class="['text-xs font-semibold', waiting(r) >= 3 ? 'text-amber-800' : 'text-slate-600']">{{ waitLabel(r) }}</span></td>
                    <td>
                        <div class="flex justify-end gap-2">
                            <button class="btn btn-success btn-sm" :aria-label="`Approve ${r.request_code}`" @click="open(r, 'approve')">Approve</button>
                            <button class="btn btn-danger btn-sm" :aria-label="`Reject ${r.request_code}`" @click="open(r, 'reject')">Reject</button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
        <EmptyState
            v-else
            :title="search ? 'No matching requests' : 'Nothing waiting for approval'"
            :text="search ? 'Try a different request ID or requester name.' : 'New requests from the branch will appear here.'"
            :icon="ClipboardCheck"
        />

        <template v-if="pending > queue.length" #footer>
            <span class="text-slate-600">Showing the oldest {{ queue.length }} of {{ pending }}. </span>
            <Link href="/approval" class="font-semibold text-emerald-800 hover:underline">View all</Link>
        </template>
    </TableCard>

    <ReviewModal :request="review?.request ?? null" :intent="review?.intent" @close="review = null" />

    <Modal :open="bulk === 'approve'" :title="`Approve ${selectedIds.length} request${selectedIds.length === 1 ? '' : 's'}?`" description="Every item is approved at the requested quantity. To change a quantity, approve that request on its own." @update:open="(v) => !v && (bulk = null)">
        <div class="flex gap-2">
            <button class="btn btn-success" :disabled="bulkBusy" @click="confirmBulkApprove"><LoaderCircle v-if="bulkBusy" class="h-4 w-4 animate-spin" /> Approve all</button>
            <button class="btn btn-secondary" @click="bulk = null">Cancel</button>
        </div>
    </Modal>

    <Modal :open="bulk === 'reject'" :title="`Reject ${selectedIds.length} request${selectedIds.length === 1 ? '' : 's'}`" description="The same reason is recorded on every selected request." @update:open="(v) => !v && (bulk = null)">
        <div>
            <label for="bulk-reason" class="mb-1 block text-sm font-medium text-slate-800">Reason for rejection</label>
            <textarea id="bulk-reason" v-model="bulkReject.reason" rows="3" class="field w-full" />
            <p v-if="bulkReject.errors.reason" class="mt-1 text-xs text-red-700" role="alert">{{ bulkReject.errors.reason }}</p>
        </div>
        <div class="flex gap-2">
            <button class="btn btn-danger-solid" :disabled="bulkReject.processing" @click="confirmBulkReject"><LoaderCircle v-if="bulkReject.processing" class="h-4 w-4 animate-spin" /> Reject all</button>
            <button class="btn btn-secondary" @click="bulk = null">Cancel</button>
        </div>
    </Modal>
</template>
