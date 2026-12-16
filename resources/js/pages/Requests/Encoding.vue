<script setup lang="ts">
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import Pagination from '@/components/ui-kit/Pagination.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import RequestDetailModal from '@/components/requests/RequestDetailModal.vue';
import RequestForm from '@/components/forms/RequestForm.vue';
import StatusBadge from '@/components/ui-kit/StatusBadge.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';
import type { InventoryRequestRow, ItemOption, Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { PencilLine } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{ items: ItemOption[]; nextCode: string; recent: Paginated<InventoryRequestRow>; status: string }>();
const filterStatus = (e: Event) => router.get('/encoding', (e.target as HTMLSelectElement).value ? { status: (e.target as HTMLSelectElement).value } : {}, { preserveState: true, preserveScroll: true });
const selected = ref<InventoryRequestRow | null>(null);
</script>

<template>
    <Head title="Encoding" />

    <AuthenticatedLayout>
        <PageHeader title="Encoding" subtitle="Encode an inventory request into the system. It will be sent to the Controller for approval." />

        <div class="grid gap-6 items-start xl:grid-cols-2">
            <section class="card p-5">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-slate-900">New Request</h2>
                    <p class="text-sm text-slate-600">Request no. <b class="text-slate-900">{{ nextCode }}</b></p>
                </div>
                <RequestForm :items="items" action="/encoding" submit-label="Submit for Approval" />
            </section>

            <TableCard id="encoded" class="scroll-mt-4" title="Requests I Encoded">
                <template #actions>
                    <label for="encoded-status" class="sr-only">Status</label>
                    <select id="encoded-status" class="field-sm" :value="status" @change="filterStatus">
                        <option value="">All statuses</option>
                        <option value="pending">Pending</option>
                        <option value="approved">For Delivery</option>
                        <option value="received">Received</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </template>
                <table v-if="recent.data.length" class="data-table">
                    <caption class="sr-only">Requests you encoded</caption>
                    <thead>
                        <tr><th scope="col">Request</th><th scope="col" class="num">Items</th><th scope="col">Status</th><th scope="col" class="text-right">Action</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="r in recent.data" :key="r.id">
                            <td>
                                <Link :href="`/requests/${r.id}`" class="font-semibold text-slate-900 underline-offset-2 hover:underline">{{ r.request_code }}</Link>
                                <p class="text-xs text-slate-600">{{ r.branch }} · {{ r.date }}</p>
                            </td>
                            <td class="num text-slate-800">{{ r.items_count }}</td>
                            <td><StatusBadge :status="r.status" /></td>
                            <td class="text-right"><button class="btn btn-secondary btn-sm" :aria-label="`View ${r.request_code}`" @click="selected = r">View</button></td>
                        </tr>
                    </tbody>
                </table>
                <EmptyState v-else :title="status ? `No ${status} requests` : 'Nothing encoded yet'" text="Requests you encode will be listed here." :icon="PencilLine" />
                <template v-if="recent.total" #footer><Pagination :links="recent.links" :from="recent.from" :to="recent.to" :total="recent.total" /></template>
            </TableCard>
        </div>

        <RequestDetailModal :request="selected" @close="selected = null" />
    </AuthenticatedLayout>
</template>
