<script setup lang="ts">
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import Pagination from '@/components/ui-kit/Pagination.vue';
import ReviewModal from '@/components/requests/ReviewModal.vue';
import StatusBadge from '@/components/ui-kit/StatusBadge.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';
import { statusLabel } from '@/lib/format';
import type { InventoryRequestRow, Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { ClipboardCheck, Search } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

const props = defineProps<{
    requests: Paginated<InventoryRequestRow>;
    status: string;
    filters: { q: string; from: string; to: string; reviewed: string };
    pendingCount: number;
}>();

const filter = reactive({ ...props.filters });

function search() {
    const query = Object.fromEntries(Object.entries({ status: props.status, ...filter }).filter(([, v]) => v));
    router.get('/approval', query, { preserveState: true, replace: true });
}

function clear() {
    filter.q = filter.from = filter.to = filter.reviewed = '';
    search();
}

const tabs = [
    { key: 'pending', label: 'Pending' },
    { key: 'approved', label: 'For Delivery' },
    { key: 'received', label: 'Received' },
    { key: 'rejected', label: 'Rejected' },
    { key: 'all', label: 'All' },
];

const selected = ref<InventoryRequestRow | null>(null);
</script>

<template>
    <Head title="Approval" />

    <AuthenticatedLayout>
        <PageHeader title="Approval" :subtitle="`${pendingCount} request${pendingCount === 1 ? '' : 's'} waiting for your review. Stock is added when the delivery is received.`" />

        <div class="mb-4 flex flex-wrap gap-2" role="tablist">
            <Link
                v-for="t in tabs"
                :key="t.key"
                :href="`/approval?status=${t.key}`"
                role="tab"
                :aria-selected="props.status === t.key"
                :class="[
                    'rounded-full px-4 py-2 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light focus-visible:ring-offset-2',
                    props.status === t.key ? 'bg-forest-light text-white' : 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-50',
                ]"
            >{{ t.label }}</Link>
        </div>

        <TableCard title="Requests" subtitle="Open a request to review its items and decide">
            <template #toolbar>
                <form class="flex flex-wrap items-end gap-3" @submit.prevent="search">
                    <div class="relative min-w-56 flex-1">
                        <label for="approval-search" class="sr-only">Search by request number or branch staff name</label>
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                        <input id="approval-search" v-model="filter.q" type="search" placeholder="Search request number or requester" class="field-sm w-full pl-9" />
                    </div>
                    <div>
                        <label for="approval-from" class="mb-1 block text-sm font-semibold text-slate-800">From</label>
                        <input id="approval-from" v-model="filter.from" type="date" class="field-sm" />
                    </div>
                    <div>
                        <label for="approval-to" class="mb-1 block text-sm font-semibold text-slate-800">To</label>
                        <input id="approval-to" v-model="filter.to" type="date" class="field-sm" />
                    </div>
                    <button type="submit" class="btn btn-primary">Search</button>
                    <button type="button" class="btn btn-secondary" @click="clear">Clear</button>
                </form>
            </template>
            <p v-if="filters.reviewed" class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-3 text-sm text-slate-700">
                Showing only requests decided {{ filters.reviewed === 'today' ? 'today' : 'in the last 30 days' }}.
                <button type="button" class="font-semibold text-emerald-800 hover:underline" @click="clear">Show all</button>
            </p>
            <table v-if="requests.data.length" class="data-table">
                <caption class="sr-only">Inventory requests</caption>
                <thead>
                    <tr>
                        <th scope="col">Request ID</th>
                        <th scope="col">Branch</th>
                        <th scope="col">Requested by</th>
                        <th scope="col">Date</th>
                        <th scope="col" class="num">Items</th>
                        <th scope="col" class="num">Qty</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="r in requests.data" :key="r.id">
                        <td><Link :href="`/requests/${r.id}`" class="font-semibold text-slate-900 underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light">{{ r.request_code }}</Link></td>
                        <td class="font-medium text-slate-900">{{ r.branch }}</td>
                        <td class="text-slate-800">{{ r.requester }}</td>
                        <td class="text-slate-700">{{ r.date }}</td>
                        <td class="num">{{ r.items_count }}</td>
                        <td class="num">{{ r.total_qty }}</td>
                        <td><StatusBadge :status="r.status" /></td>
                        <td class="text-right"><button class="btn btn-primary btn-sm" @click="selected = r">View</button></td>
                    </tr>
                </tbody>
            </table>
            <EmptyState v-else :title="`No ${props.status === 'all' ? '' : statusLabel(props.status).toLowerCase() + ' '}requests`" text="Requests will appear here as they are submitted." :icon="ClipboardCheck" />
            <template #footer>
                <Pagination :links="requests.links" :from="requests.from" :to="requests.to" :total="requests.total" />
            </template>
        </TableCard>

        <ReviewModal :request="selected" @close="selected = null" />
    </AuthenticatedLayout>
</template>
