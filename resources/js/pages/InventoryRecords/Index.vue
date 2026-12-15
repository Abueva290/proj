<script setup lang="ts">
import ConfirmDialog from '@/components/ui-kit/ConfirmDialog.vue';
import SummaryList from '@/components/ui-kit/SummaryList.vue';
import BranchLocation from '@/components/ui-kit/BranchLocation.vue';
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import BranchSelect from '@/components/forms/BranchSelect.vue';
import FormField from '@/components/forms/FormField.vue';
import Modal from '@/components/ui-kit/Modal.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import Pagination from '@/components/ui-kit/Pagination.vue';
import StatCard from '@/components/ui-kit/StatCard.vue';
import StatusBadge from '@/components/ui-kit/StatusBadge.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';
import { num, peso, shortDateTime } from '@/lib/format';
import type { Paginated, RecordItem, SharedData } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { AlertTriangle, Archive, ArchiveRestore, Boxes, PackageX, Plus, Search, SearchX } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';

const props = defineProps<{
    items: Paginated<RecordItem>;
    filters: { search: string; category: string | number; branch: string | number; location: string; status: string; view: string };
    locations: string[];
    categories: { id: number; name: string }[];
    stats: { total: number; low: number; out: number; archived: number };
}>();

const filter = reactive({ search: props.filters.search, category: String(props.filters.category ?? ''), branch: (props.filters.branch ? Number(props.filters.branch) : '') as number | '', location: props.filters.location, status: props.filters.status, view: props.filters.view });
const isArchive = computed(() => props.filters.view === 'archived');

function apply() {
    const query = Object.fromEntries(Object.entries(filter).filter(([, v]) => v));
    router.get('/inventory-records', query, { preserveState: true, replace: true });
}

const editing = ref<RecordItem | null>(null);
const open = ref(false);
const confirming = ref(false);
const summary = computed(() => [
    { label: 'Item', value: form.name },
    { label: 'Branch', value: usePage<SharedData>().props.branches.find((b) => b.id === form.branch_id)?.name ?? '' },
    { label: 'Location', value: form.location },
    { label: 'Qty on hand', value: `${num(Number(form.qty_on_hand))} ${form.unit}` },
    { label: 'Unit price', value: peso(Number(form.unit_price)) },
    { label: 'Reorder level', value: `${num(Number(form.reorder_level))} ${form.unit}` },
]);
const form = useForm({ name: '', category_id: '' as number | '', branch_id: '' as number | '', location: '', unit_price: '' as number | '', qty_on_hand: '' as number | '', unit: '', reorder_level: '' as number | '' });

const target = ref<RecordItem | null>(null);
const moving = useForm({});
const moveError = computed(() => (moving.errors as Record<string, string | undefined>).archive);

function askMove(item: RecordItem) {
    moving.clearErrors();
    target.value = item;
}

function move() {
    if (!target.value) return;
    moving.post(`/inventory-records/${target.value.id}/${isArchive.value ? 'restore' : 'archive'}`, { preserveScroll: true, onSuccess: () => (target.value = null) });
}

function openAdd() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    open.value = true;
}

function openEdit(item: RecordItem) {
    editing.value = item;
    form.clearErrors();
    form.name = item.name;
    form.category_id = item.category_id;
    form.branch_id = item.branch_id ?? '';
    form.qty_on_hand = item.qty_on_hand;
    form.location = item.location ?? '';
    form.unit_price = item.unit_price;
    form.unit = item.unit;
    form.reorder_level = item.reorder_level;
    open.value = true;
}

function save() {
    const options = { preserveScroll: true, onSuccess: () => (open.value = false), onFinish: () => (confirming.value = false) };
    if (editing.value) form.put(`/inventory-records/${editing.value.id}`, options);
    else form.post('/inventory-records', options);
}
</script>

<template>
    <Head title="Inventory Records" />

    <AuthenticatedLayout>
        <PageHeader title="Inventory Records" subtitle="Current stock levels across all tracked items">
            <button class="btn btn-primary" @click="openAdd"><Plus class="h-4 w-4" aria-hidden="true" /> Add Item</button>
        </PageHeader>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <StatCard label="Total Items" :value="stats.total" :icon="Boxes" tone="sky" hint="All tracked items" href="/inventory-records" />
            <StatCard label="Low Stock" :value="stats.low" :icon="AlertTriangle" tone="orange" :highlight="stats.low > 0" hint="At or below reorder level" href="/inventory-records?status=low" />
            <StatCard label="Out of Stock" :value="stats.out" :icon="PackageX" tone="rose" :highlight="stats.out > 0" hint="Nothing on hand" href="/inventory-records?status=out" />
        </div>

        <nav class="mt-6 flex flex-wrap gap-2" aria-label="Item list">
            <Link
                v-for="t in [
                    { label: `Active (${stats.total})`, href: '/inventory-records', on: !isArchive },
                    { label: `Archived (${stats.archived})`, href: '/inventory-records?view=archived', on: isArchive },
                ]"
                :key="t.href"
                :href="t.href"
                :aria-current="t.on ? 'page' : undefined"
                :class="[
                    'rounded-full border px-4 py-2 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light focus-visible:ring-offset-2',
                    t.on ? 'border-forest-light bg-forest-light text-white' : 'border-slate-300 bg-white text-slate-800 hover:bg-slate-50',
                ]"
            >{{ t.label }}</Link>
        </nav>

        <TableCard class="mt-4" :title="isArchive ? 'Archived Items' : 'Items'" :subtitle="isArchive ? 'Hidden from stock entries and new requests. Their history stays in the reports.' : 'Search by name, or filter by category, branch, location or stock status'">
            <template #toolbar>
                <form class="flex flex-wrap gap-3" @submit.prevent="apply">
                    <div class="relative min-w-56 flex-1">
                        <label for="records-search" class="sr-only">Search items</label>
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                        <input id="records-search" v-model="filter.search" type="search" placeholder="Search item name or ID" class="field-sm w-full pl-9" />
                    </div>
                    <div>
                        <label for="records-category" class="sr-only">Category</label>
                        <select id="records-category" v-model="filter.category" class="field-sm w-48" @change="apply">
                            <option value="">All categories</option>
                            <option v-for="c in categories" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="records-branch" class="sr-only">Branch</label>
                        <BranchSelect id="records-branch" v-model="filter.branch" all="All branches" class="field-sm w-40" @change="apply" />
                    </div>
                    <div v-if="!isArchive">
                        <label for="records-location" class="sr-only">Location</label>
                        <select id="records-location" v-model="filter.location" class="field-sm w-48" @change="apply">
                            <option value="">All locations</option>
                            <option v-for="l in locations" :key="l">{{ l }}</option>
                        </select>
                    </div>
                    <div v-if="!isArchive">
                        <label for="records-status" class="sr-only">Stock status</label>
                        <select id="records-status" v-model="filter.status" class="field-sm w-44" @change="apply">
                            <option value="">Any status</option>
                            <option value="restock">Needs restocking</option>
                            <option value="in">In stock</option>
                            <option value="low">Low stock</option>
                            <option value="out">Out of stock</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Search</button>
                </form>
            </template>

            <table v-if="items.data.length" class="data-table">
                <caption class="sr-only">Inventory records</caption>
                <thead>
                    <tr>
                        <th scope="col">Item</th>
                        <th scope="col">Branch / location</th>
                        <th scope="col" class="num">On hand</th>
                        <th scope="col" class="num">Reorder at</th>
                        <th scope="col" class="num">Unit price</th>
                        <th scope="col">Status</th>
                        <th scope="col">{{ isArchive ? 'Archived on' : 'Updated' }}</th>
                        <th scope="col" class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="i in items.data" :key="i.id">
                        <td><p class="font-semibold text-slate-900">{{ i.name }}</p><p class="text-xs text-slate-600">{{ i.category }}</p></td>
                        <td><BranchLocation :branch="i.branch" :location="i.location" /></td>
                        <td class="num text-slate-900">{{ num(i.qty_on_hand) }} {{ i.unit }}</td>
                        <td class="num text-slate-700">{{ num(i.reorder_level) }} {{ i.unit }}</td>
                        <td class="num text-slate-900">{{ peso(i.unit_price) }}</td>
                        <td><StatusBadge :status="i.status" /></td>
                        <td class="whitespace-nowrap text-slate-700">{{ i.archived_at ? shortDateTime(i.archived_at) : i.updated_at }}</td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <template v-if="!i.archived_at">
                                    <button class="btn btn-secondary btn-sm" :aria-label="`Edit ${i.name}`" @click="openEdit(i)">Edit</button>
                                    <button class="btn btn-secondary btn-sm" :aria-label="`Archive ${i.name}`" @click="askMove(i)"><Archive class="h-4 w-4" aria-hidden="true" /> Archive</button>
                                </template>
                                <button v-else class="btn btn-secondary btn-sm" :aria-label="`Restore ${i.name}`" @click="askMove(i)"><ArchiveRestore class="h-4 w-4" aria-hidden="true" /> Restore</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
            <EmptyState v-else :title="isArchive ? 'No archived items' : 'No items found'" :text="isArchive ? 'Items you archive will be listed here.' : 'Try a different search or add a new item.'" :icon="SearchX" />
            <template #footer>
                <Pagination :links="items.links" :from="items.from" :to="items.to" :total="items.total" />
            </template>
        </TableCard>

        <Modal v-model:open="open" :title="editing ? `Edit ${editing.name}` : 'Add Item'" description="Set the starting quantity and the level at which this item counts as low stock.">
            <form class="space-y-4" @submit.prevent="confirming = true">
                <FormField id="f-name" label="Name" :error="form.errors.name">
                    <input id="f-name" v-model="form.name" required maxlength="255" class="field" />
                </FormField>
                <FormField id="f-cat" label="Category" :error="form.errors.category_id">
                    <select id="f-cat" v-model="form.category_id" required class="field">
                        <option value="" disabled>Select category…</option>
                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </FormField>
                <FormField id="f-branch" label="Branch" :error="form.errors.branch_id">
                    <BranchSelect id="f-branch" v-model="form.branch_id" class="field" />
                </FormField>
                <FormField id="f-loc" label="Storage location" :error="form.errors.location">
                    <input id="f-loc" v-model="form.location" list="known-locations" required maxlength="100" placeholder="For example: Freezer 1, Dry Storage - Shelf A" class="field" />
                    <datalist id="known-locations"><option v-for="l in locations" :key="l" :value="l" /></datalist>
                </FormField>
                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField id="f-qty" label="Qty on hand" :error="form.errors.qty_on_hand">
                        <input id="f-qty" v-model="form.qty_on_hand" type="number" min="0" step="0.01" required class="field" />
                    </FormField>
                    <FormField id="f-unit" label="Unit" :error="form.errors.unit">
                        <input id="f-unit" v-model="form.unit" placeholder="kg, L, cans" required maxlength="20" class="field" />
                    </FormField>
                    <FormField id="f-price" label="Unit price (₱)" :error="form.errors.unit_price">
                        <input id="f-price" v-model="form.unit_price" type="number" min="0" step="0.01" required class="field" />
                    </FormField>
                    <FormField id="f-reorder" label="Reorder level" :error="form.errors.reorder_level">
                        <input id="f-reorder" v-model="form.reorder_level" type="number" min="0" step="0.01" required class="field" />
                    </FormField>
                </div>
                <button type="submit" class="btn btn-primary">{{ editing ? 'Save Changes' : 'Add Item' }}</button>
                <ConfirmDialog v-model:open="confirming" :title="editing ? 'Save these changes?' : 'Add this item?'" :confirm-label="editing ? 'Yes, save' : 'Yes, add'" :busy="form.processing" @confirm="save">
                    <SummaryList :rows="summary" />
                </ConfirmDialog>
            </form>
        </Modal>

        <ConfirmDialog
            :open="!!target"
            :title="isArchive ? `Restore ${target?.name}?` : `Archive ${target?.name}?`"
            :description="isArchive ? 'It will be available again for stock entries and new requests.' : 'It will be hidden from stock entries and new requests. Nothing is deleted, and you can restore it anytime.'"
            :confirm-label="isArchive ? 'Yes, restore' : 'Yes, archive'"
            :busy="moving.processing"
            @update:open="(v) => !v && (target = null)"
            @confirm="move"
        >
            <p v-if="!isArchive && target && target.qty_on_hand > 0" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                There is still {{ num(target.qty_on_hand) }} {{ target.unit }} on hand. Archived items are not counted in the stock value.
            </p>
            <p v-if="moveError" role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">{{ moveError }}</p>
        </ConfirmDialog>
    </AuthenticatedLayout>
</template>
