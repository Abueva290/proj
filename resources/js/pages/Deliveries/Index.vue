<script setup lang="ts">
import BranchSelect from '@/components/forms/BranchSelect.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import ReceiveButton from '@/components/requests/ReceiveButton.vue';
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import Pagination from '@/components/ui-kit/Pagination.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';
import { num, shortDateTime } from '@/lib/format';
import type { InventoryRequestRow, Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Truck } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{ deliveries: Paginated<InventoryRequestRow>; status: 'approved' | 'received'; branch: number | string; waiting: number }>();

const tabs = [
    { key: 'approved', label: 'For Delivery' },
    { key: 'received', label: 'Received' },
];
const received = computed(() => props.status === 'received');
const branch = ref<number | ''>(props.branch ? Number(props.branch) : '');
const load = (status: string) => router.get('/deliveries', { status, ...(branch.value ? { branch: branch.value } : {}) }, { preserveScroll: true });
</script>

<template>
    <Head title="Deliveries" />

    <AuthenticatedLayout>
        <PageHeader title="Deliveries" :subtitle="`${waiting} approved request${waiting === 1 ? '' : 's'} waiting to arrive. Stock is added when you mark a delivery as received.`" />

        <div class="mb-5 flex flex-wrap gap-2" role="tablist" aria-label="Delivery status">
            <button
                v-for="t in tabs"
                :key="t.key"
                type="button"
                role="tab"
                :aria-selected="status === t.key"
                :class="[
                    'rounded-full px-4 py-2 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light focus-visible:ring-offset-2',
                    status === t.key ? 'bg-forest-light text-white' : 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-50',
                ]"
                @click="load(t.key)"
            >{{ t.label }}</button>
        </div>

        <TableCard :title="received ? 'Received deliveries' : 'For delivery'" :subtitle="received ? 'Newest first' : 'Oldest approval first'">
            <template #toolbar>
                <label for="delivery-branch" class="sr-only">Branch</label>
                <BranchSelect id="delivery-branch" v-model="branch" all="All branches" class="field-sm w-40" @change="load(status)" />
            </template>
            <table v-if="deliveries.data.length" class="data-table">
                <caption class="sr-only">Deliveries</caption>
                <thead>
                    <tr>
                        <th scope="col">Request</th>
                        <th scope="col">Deliver to</th>
                        <th scope="col">Items</th>
                        <th scope="col">{{ received ? 'Received' : 'Approved' }}</th>
                        <th v-if="!received" scope="col" class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="r in deliveries.data" :key="r.id">
                        <td>
                            <Link :href="`/requests/${r.id}`" class="font-semibold text-slate-900 underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light">{{ r.request_code }}</Link>
                            <p class="text-xs text-slate-600">{{ r.requester }}</p>
                        </td>
                        <td class="font-medium text-slate-900">{{ r.branch }}</td>
                        <td class="text-slate-800"><p v-for="l in r.items.filter((i) => i.quantity_approved)" :key="l.id">{{ l.name }} · {{ num(l.quantity_approved) }} {{ l.unit }}</p></td>
                        <td class="text-slate-700">
                            {{ shortDateTime((received ? r.received_at : r.approved_at) ?? '') }}
                            <p v-if="received && r.receiver" class="text-xs text-slate-600">by {{ r.receiver }}</p>
                        </td>
                        <td v-if="!received" class="text-right"><ReceiveButton :request="r" small /></td>
                    </tr>
                </tbody>
            </table>
            <EmptyState v-else :title="received ? 'No received deliveries yet' : 'Nothing is on the way'" :text="received ? 'Deliveries you mark as received are listed here.' : 'Requests appear here after the Controller approves them.'" :icon="Truck" />
            <template #footer><Pagination :links="deliveries.links" :from="deliveries.from" :to="deliveries.to" :total="deliveries.total" /></template>
        </TableCard>
    </AuthenticatedLayout>
</template>
