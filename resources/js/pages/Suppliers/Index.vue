<script setup lang="ts">
import FormField from '@/components/forms/FormField.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import ConfirmDialog from '@/components/ui-kit/ConfirmDialog.vue';
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import Modal from '@/components/ui-kit/Modal.vue';
import Pagination from '@/components/ui-kit/Pagination.vue';
import SummaryList from '@/components/ui-kit/SummaryList.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';
import { peso } from '@/lib/format';
import type { Paginated, SupplierRow } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Archive, ArchiveRestore, Plus, Search, Truck } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    suppliers: Paginated<SupplierRow>;
    filters: { search: string; view: string };
    counts: { active: number; archived: number };
}>();

const isArchive = computed(() => props.filters.view === 'archived');
const search = ref(props.filters.search);

function apply() {
    const query = Object.fromEntries(Object.entries({ search: search.value, view: props.filters.view }).filter(([, v]) => v));
    router.get('/suppliers', query, { preserveState: true, replace: true });
}

const tabs = computed(() => [
    { label: `Active (${props.counts.active})`, href: '/suppliers', on: !isArchive.value },
    { label: `Archived (${props.counts.archived})`, href: '/suppliers?view=archived', on: isArchive.value },
]);

const open = ref(false);
const confirming = ref(false);
const editing = ref<SupplierRow | null>(null);
const form = useForm({ name: '', contact_person: '', phone: '', email: '', address: '' });

const summary = computed(() => [
    { label: 'Supplier', value: form.name },
    { label: 'Contact person', value: form.contact_person || 'Not set' },
    { label: 'Phone', value: form.phone || 'Not set' },
    { label: 'Email', value: form.email || 'Not set' },
    { label: 'Address', value: form.address || 'Not set' },
]);

function openForm(supplier: SupplierRow | null) {
    editing.value = supplier;
    form.clearErrors();
    form.name = supplier?.name ?? '';
    form.contact_person = supplier?.contact_person ?? '';
    form.phone = supplier?.phone ?? '';
    form.email = supplier?.email ?? '';
    form.address = supplier?.address ?? '';
    open.value = true;
}

function save() {
    const options = { preserveScroll: true, onSuccess: () => (open.value = false), onFinish: () => (confirming.value = false) };
    if (editing.value) form.put(`/suppliers/${editing.value.id}`, options);
    else form.post('/suppliers', options);
}

const target = ref<SupplierRow | null>(null);
const moving = useForm({});

function move() {
    if (!target.value) return;
    moving.post(`/suppliers/${target.value.id}/${isArchive.value ? 'restore' : 'archive'}`, { preserveScroll: true, onSuccess: () => (target.value = null) });
}
</script>

<template>
    <Head title="Suppliers" />

    <AuthenticatedLayout>
        <PageHeader title="Suppliers" subtitle="Who your stock comes from. Staff choose a supplier when they record a delivery.">
            <button class="btn btn-primary" @click="openForm(null)"><Plus class="h-4 w-4" aria-hidden="true" /> Add Supplier</button>
        </PageHeader>

        <nav class="mb-4 flex flex-wrap gap-2" aria-label="Supplier list">
            <Link
                v-for="t in tabs"
                :key="t.href"
                :href="t.href"
                :aria-current="t.on ? 'page' : undefined"
                :class="[
                    'rounded-full border px-4 py-2 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light focus-visible:ring-offset-2',
                    t.on ? 'border-forest-light bg-forest-light text-white' : 'border-slate-300 bg-white text-slate-800 hover:bg-slate-50',
                ]"
            >{{ t.label }}</Link>
        </nav>

        <TableCard :title="isArchive ? 'Archived Suppliers' : 'Suppliers'" :subtitle="isArchive ? 'Hidden from Stock In. Their past deliveries stay in the reports.' : 'Click the number of deliveries to see them in the report'">
            <template #toolbar>
                <form class="flex flex-wrap gap-3" @submit.prevent="apply">
                    <div class="relative min-w-56 flex-1">
                        <label for="supplier-search" class="sr-only">Search suppliers</label>
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                        <input id="supplier-search" v-model="search" type="search" placeholder="Search supplier or contact person" class="field-sm w-full pl-9" />
                    </div>
                    <button type="submit" class="btn btn-primary">Search</button>
                </form>
            </template>

            <table v-if="suppliers.data.length" class="data-table">
                <caption class="sr-only">Suppliers</caption>
                <thead>
                    <tr>
                        <th scope="col">Supplier</th>
                        <th scope="col">Contact</th>
                        <th scope="col" class="num">Deliveries</th>
                        <th scope="col" class="num">Total purchased</th>
                        <th scope="col" class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="s in suppliers.data" :key="s.id">
                        <td><p class="font-semibold text-slate-900">{{ s.name }}</p><p class="text-xs text-slate-600">{{ s.address ?? 'No address' }}</p></td>
                        <td><p class="text-slate-800">{{ s.contact_person ?? 'Not set' }}</p><p class="text-xs text-slate-600">{{ [s.phone, s.email].filter(Boolean).join(' · ') || 'No phone or email' }}</p></td>
                        <td class="num">
                            <Link v-if="s.deliveries" :href="`/reports?type=movement&movement=stock_in&supplier=${s.id}`" :aria-label="`${s.deliveries} deliveries from ${s.name}. View report`" class="font-semibold text-emerald-800 underline underline-offset-2">{{ s.deliveries }}</Link>
                            <span v-else class="text-slate-700">0</span>
                        </td>
                        <td class="num font-semibold text-slate-900">{{ peso(s.purchased) }}</td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <template v-if="!s.archived">
                                    <button class="btn btn-secondary btn-sm" :aria-label="`Edit ${s.name}`" @click="openForm(s)">Edit</button>
                                    <button class="btn btn-secondary btn-sm" :aria-label="`Archive ${s.name}`" @click="target = s"><Archive class="h-4 w-4" aria-hidden="true" /> Archive</button>
                                </template>
                                <button v-else class="btn btn-secondary btn-sm" :aria-label="`Restore ${s.name}`" @click="target = s"><ArchiveRestore class="h-4 w-4" aria-hidden="true" /> Restore</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
            <EmptyState v-else :title="filters.search ? 'No suppliers match your search' : isArchive ? 'No archived suppliers' : 'No suppliers yet'" :text="filters.search ? 'Try a different name.' : isArchive ? 'Suppliers you archive will be listed here.' : 'Add a supplier so staff can choose it in Stock In.'" :icon="Truck" />
            <template v-if="suppliers.total" #footer><Pagination :links="suppliers.links" :from="suppliers.from" :to="suppliers.to" :total="suppliers.total" /></template>
        </TableCard>

        <Modal v-model:open="open" :title="editing ? `Edit ${editing.name}` : 'Add Supplier'" description="Only the name is required.">
            <form class="space-y-4" @submit.prevent="confirming = true">
                <FormField id="s-name" label="Supplier name" :error="form.errors.name"><input id="s-name" v-model="form.name" required maxlength="255" class="field" /></FormField>
                <FormField id="s-contact" label="Contact person" :error="form.errors.contact_person"><input id="s-contact" v-model="form.contact_person" maxlength="255" class="field" /></FormField>
                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField id="s-phone" label="Phone" :error="form.errors.phone"><input id="s-phone" v-model="form.phone" type="tel" maxlength="30" class="field" /></FormField>
                    <FormField id="s-email" label="Email" :error="form.errors.email"><input id="s-email" v-model="form.email" type="email" maxlength="255" class="field" /></FormField>
                </div>
                <FormField id="s-address" label="Address" :error="form.errors.address"><input id="s-address" v-model="form.address" maxlength="255" class="field" /></FormField>
                <button type="submit" class="btn btn-primary">{{ editing ? 'Save Changes' : 'Add Supplier' }}</button>
                <ConfirmDialog v-model:open="confirming" :title="editing ? 'Save these changes?' : 'Add this supplier?'" :confirm-label="editing ? 'Yes, save' : 'Yes, add'" :busy="form.processing" @confirm="save">
                    <SummaryList :rows="summary" />
                </ConfirmDialog>
            </form>
        </Modal>

        <ConfirmDialog
            :open="!!target"
            :title="isArchive ? `Restore ${target?.name}?` : `Archive ${target?.name}?`"
            :description="isArchive ? 'Staff will be able to choose it in Stock In again.' : 'Staff will no longer see it in Stock In. Past deliveries are kept, and you can restore it anytime.'"
            :confirm-label="isArchive ? 'Yes, restore' : 'Yes, archive'"
            :busy="moving.processing"
            @update:open="(v) => !v && (target = null)"
            @confirm="move"
        />
    </AuthenticatedLayout>
</template>
