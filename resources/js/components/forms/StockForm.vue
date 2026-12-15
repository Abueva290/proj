<script setup lang="ts">
import BranchSelect from '@/components/forms/BranchSelect.vue';
import FormField from '@/components/forms/FormField.vue';
import ConfirmDialog from '@/components/ui-kit/ConfirmDialog.vue';
import SummaryList from '@/components/ui-kit/SummaryList.vue';
import { num, peso } from '@/lib/format';
import type { ItemOption, SharedData, SupplierOption } from '@/types';
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps<{ mode: 'in' | 'out'; items: ItemOption[]; suppliers?: SupplierOption[] }>();

const isIn = computed(() => props.mode === 'in');
const title = computed(() => (isIn.value ? 'Stock In' : 'Stock Out'));
const form = useForm({ inventory_item_id: '' as number | '', quantity: '' as number | '', unit_price: '' as number | '', supplier_id: '' as number | '', notes: '' });
const branch = ref<number | ''>('');
const branchName = computed(() => usePage<SharedData>().props.branches.find((b) => b.id === branch.value)?.name ?? '');
const branchItems = computed(() => props.items.filter((i) => i.branch_id === branch.value));
const selected = computed(() => props.items.find((i) => i.id === form.inventory_item_id));
const total = computed(() => Number(form.quantity || 0) * Number(form.unit_price || 0));
const confirming = ref(false);

// Start from the last price paid so staff only retype it when it changed.
watch(
    () => form.inventory_item_id,
    () => (form.unit_price = isIn.value ? selected.value?.unit_price || '' : ''),
);

const summary = computed(() => {
    const item = selected.value;
    if (!item) return [];
    const qty = Number(form.quantity);
    const after = (item.qty_on_hand ?? 0) + (isIn.value ? qty : -qty);
    return [
        { label: 'Branch', value: branchName.value },
        { label: 'Item', value: item.name },
        { label: 'Location', value: item.location ?? 'Not set' },
        ...(isIn.value ? [{ label: 'Supplier', value: props.suppliers?.find((s) => s.id === form.supplier_id)?.name ?? 'None' }] : []),
        { label: 'Quantity', value: `${num(qty)} ${item.unit}` },
        ...(isIn.value
            ? [
                  { label: `Price per ${item.unit}`, value: peso(Number(form.unit_price)) },
                  { label: 'Total cost', value: peso(total.value), strong: true },
              ]
            : []),
        { label: 'On hand after saving', value: `${num(after)} ${item.unit}` },
    ];
});

function save() {
    form.post(isIn.value ? '/stock-in' : '/stock-out', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onFinish: () => (confirming.value = false),
    });
}
</script>

<template>
    <form class="card space-y-4 p-5" @submit.prevent="confirming = true">
        <h2 class="text-lg font-semibold text-slate-900">New {{ title }} Entry</h2>

        <FormField id="stock-branch" label="Branch">
            <BranchSelect id="stock-branch" v-model="branch" class="field" @change="form.inventory_item_id = ''" />
            <p v-if="branch && !branchItems.length" class="mt-1 text-sm text-slate-600">{{ branchName }} has no items yet. The Controller can add them in Inventory Records.</p>
        </FormField>

        <FormField id="stock-item" label="Item" :error="form.errors.inventory_item_id">
            <select id="stock-item" v-model="form.inventory_item_id" class="field" required :disabled="!branch">
                <option value="" disabled>{{ branch ? 'Select item…' : 'Select a branch first' }}</option>
                <option v-for="i in branchItems" :key="i.id" :value="i.id">{{ i.name }}</option>
            </select>
        </FormField>

        <dl v-if="selected" class="grid grid-cols-2 gap-4 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm">
            <div><dt class="text-slate-600">On hand</dt><dd class="font-semibold text-slate-900">{{ num(selected.qty_on_hand) }} {{ selected.unit }}</dd></div>
            <div><dt class="text-slate-600">Location</dt><dd class="font-semibold text-slate-900">{{ selected.location ?? 'Not set' }}</dd></div>
        </dl>

        <div :class="['grid gap-4', isIn ? 'sm:grid-cols-2' : '']">
            <FormField id="stock-qty" :label="`Quantity${selected ? ` (${selected.unit})` : ''}`" :error="form.errors.quantity">
                <input id="stock-qty" v-model="form.quantity" type="number" min="0.01" step="0.01" :max="isIn ? undefined : selected?.qty_on_hand" required class="field" />
            </FormField>
            <FormField v-if="isIn" id="stock-price" :label="`Price per ${selected?.unit ?? 'unit'} (₱)`" :error="form.errors.unit_price">
                <input id="stock-price" v-model="form.unit_price" type="number" min="0.01" step="0.01" required class="field" />
            </FormField>
        </div>

        <FormField v-if="isIn" id="stock-supplier" label="Supplier (optional)" :error="form.errors.supplier_id">
            <select id="stock-supplier" v-model="form.supplier_id" class="field">
                <option value="">No supplier</option>
                <option v-for="s in suppliers" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
            <p v-if="!suppliers?.length" class="mt-1 text-sm text-slate-600">No suppliers yet. The Controller can add them on the Suppliers page.</p>
        </FormField>

        <p v-if="isIn" class="flex items-baseline justify-between rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
            Total cost <b class="text-lg tabular-nums text-slate-900">{{ peso(total) }}</b>
        </p>

        <FormField id="stock-notes" label="Notes (optional)" :error="form.errors.notes">
            <textarea id="stock-notes" v-model="form.notes" rows="3" maxlength="500" class="field" :placeholder="isIn ? 'Delivery receipt no., remarks…' : 'Lunch service, spoilage…'" />
        </FormField>

        <button type="submit" class="btn btn-primary">Save {{ title }}</button>

        <ConfirmDialog v-model:open="confirming" :title="`Save this ${title.toLowerCase()} entry?`" description="Check the details. Stock is updated as soon as you confirm." confirm-label="Yes, save" :busy="form.processing" @confirm="save">
            <SummaryList :rows="summary" />
        </ConfirmDialog>
    </form>
</template>
