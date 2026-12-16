<script setup lang="ts">
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import Modal from '@/components/ui-kit/Modal.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import Pagination from '@/components/ui-kit/Pagination.vue';
import RequestDetailModal from '@/components/requests/RequestDetailModal.vue';
import RequestForm from '@/components/forms/RequestForm.vue';
import StatusBadge from '@/components/ui-kit/StatusBadge.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';
import type { InventoryRequestRow, ItemOption, Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import { ClipboardList, Plus } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

const props = defineProps<{
    requests: Paginated<InventoryRequestRow>;
    filters: { q: string; status: string; from: string; to: string };
    items: ItemOption[];
}>();

const filter = reactive({ ...props.filters });
const selected = ref<InventoryRequestRow | null>(null);
const creating = ref(false);

function search() {
    const query = Object.fromEntries(Object.entries(filter).filter(([, v]) => v));
    router.get('/inventory-requests', query, { preserveState: true, replace: true });
}
</script>

<template>
    <Head title="Inventory Request" />

    <AuthenticatedLayout>
        <PageHeader title="Inventory Request" subtitle="Ask the controller for more stock and track each request.">
            <button class="btn btn-primary" @click="creating = true"><Plus class="h-4 w-4" aria-hidden="true" /> New Request</button>
        </PageHeader>

        <TableCard title="My Requests" subtitle="Filter by status or date range">
            <template #toolbar>
                <form class="flex flex-wrap items-end gap-4" @submit.prevent="search">
                    <div class="relative min-w-52 flex-1">
                        <label for="filter-q" class="sr-only">Search request number</label>
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                        <input id="filter-q" v-model="filter.q" type="search" placeholder="Search request number" class="field-sm w-full pl-9" />
                    </div>
                    <div>
                        <label for="filter-status" class="mb-1 block text-sm font-semibold text-slate-800">Status</label>
                        <select id="filter-status" v-model="filter.status" class="field-sm w-44">
                            <option value="">All Status</option>
                            <option value="pending">Pending</option>
                            <option value="approved">For Delivery</option>
                            <option value="received">Received</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <div>
                        <label for="filter-from" class="mb-1 block text-sm font-semibold text-slate-800">From</label>
                        <input id="filter-from" v-model="filter.from" type="date" class="field-sm" />
                    </div>
                    <div>
                        <label for="filter-to" class="mb-1 block text-sm font-semibold text-slate-800">To</label>
                        <input id="filter-to" v-model="filter.to" type="date" class="field-sm" />
                    </div>
                    <button type="submit" class="btn btn-primary ml-auto">Search</button>
                </form>
            </template>

            <table v-if="requests.data.length" class="data-table">
                <caption class="sr-only">Your inventory requests</caption>
                <thead>
                    <tr>
                        <th scope="col">Request ID</th>
                        <th scope="col">Branch</th>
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
                        <td class="text-slate-700">{{ r.date }}</td>
                        <td class="num">{{ r.items_count }}</td>
                        <td class="num">{{ r.total_qty }}</td>
                        <td><StatusBadge :status="r.status" /></td>
                        <td class="text-right"><button class="btn btn-secondary btn-sm" @click="selected = r">View</button></td>
                    </tr>
                </tbody>
            </table>
            <EmptyState v-else title="No requests match your filters" text="Adjust the filters or create a new request." :icon="ClipboardList" />
            <template #footer>
                <Pagination :links="requests.links" :from="requests.from" :to="requests.to" :total="requests.total" />
            </template>
        </TableCard>

        <RequestDetailModal :request="selected" @close="selected = null" />

        <Modal v-model:open="creating" title="New Inventory Request" description="Choose the items you need and how much of each.">
            <RequestForm :items="items" action="/inventory-requests" submit-label="Submit Request" @saved="creating = false" />
        </Modal>
    </AuthenticatedLayout>
</template>
