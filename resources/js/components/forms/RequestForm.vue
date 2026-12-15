<script setup lang="ts">
import BranchSelect from '@/components/forms/BranchSelect.vue';
import ConfirmDialog from '@/components/ui-kit/ConfirmDialog.vue';
import SummaryList from '@/components/ui-kit/SummaryList.vue';
import { num } from '@/lib/format';
import type { ItemOption, SharedData } from '@/types';
import { useForm, usePage } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    items: ItemOption[];
    action: string;
    submitLabel: string;
    initialLines?: { inventory_item_id: number; quantity: number }[];
    initialNotes?: string;
    resubmitOf?: number;
}>();
const emit = defineEmits<{ saved: [] }>();

const blank = () => ({ inventory_item_id: '' as number | '', quantity: '' as number | '' });
const form = useForm({
    items: props.initialLines?.length ? props.initialLines.map((l) => ({ ...l })) : [blank()],
    notes: props.initialNotes ?? '',
    resubmit_of: props.resubmitOf ?? null,
});

// A request covers one branch, so the branch is chosen first and only its items are offered.
const branch = ref<number | ''>(props.items.find((i) => i.id === props.initialLines?.[0]?.inventory_item_id)?.branch_id ?? '');
const branchName = computed(() => usePage<SharedData>().props.branches.find((b) => b.id === branch.value)?.name ?? '');
function clearLines() {
    form.items = [blank()];
    form.clearErrors();
}

const unitFor = (id: number | '') => props.items.find((i) => i.id === id)?.unit ?? '';
const usedIds = computed(() => form.items.map((l) => l.inventory_item_id));
const available = (current: number | '') => props.items.filter((i) => i.branch_id === branch.value && (i.id === current || !usedIds.value.includes(i.id)));

const error = (key: string) => (form.errors as Record<string, string | undefined>)[key];

const confirming = ref(false);
const summary = computed(() => [
    { label: 'Branch', value: branchName.value },
    ...form.items.map((l) => ({ label: props.items.find((i) => i.id === l.inventory_item_id)?.name ?? '', value: `${num(Number(l.quantity))} ${unitFor(l.inventory_item_id)}` })),
]);

function submit() {
    form.post(props.action, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            branch.value = '';
            form.clearErrors();
            emit('saved');
        },
        onFinish: () => (confirming.value = false),
    });
}
</script>

<template>
    <form class="space-y-4" @submit.prevent="confirming = true">
        <div>
            <label for="req-branch" class="mb-1 block text-sm font-semibold text-slate-800">Branch</label>
            <BranchSelect id="req-branch" v-model="branch" class="field" @change="clearLines" />
            <p v-if="branch && !items.some((i) => i.branch_id === branch)" class="mt-1 text-sm text-slate-600">{{ branchName }} has no items yet. The Controller can add them in Inventory Records.</p>
        </div>

        <div class="space-y-3">
            <div v-for="(line, i) in form.items" :key="i">
                <div class="flex items-start gap-2">
                    <div class="flex-1">
                        <select v-model="line.inventory_item_id" class="field" required :disabled="!branch" :aria-label="`Item ${i + 1}`">
                            <option value="" disabled>{{ branch ? 'Select item…' : 'Select a branch first' }}</option>
                            <option v-for="item in available(line.inventory_item_id)" :key="item.id" :value="item.id">{{ item.name }} ({{ item.unit }})</option>
                        </select>
                        <p v-if="error(`items.${i}.inventory_item_id`)" class="mt-1 text-sm text-red-700" role="alert">{{ error(`items.${i}.inventory_item_id`) }}</p>
                    </div>
                    <div class="w-36">
                        <div class="relative">
                            <input
                                v-model="line.quantity"
                                type="number"
                                min="0.01"
                                step="0.01"
                                required
                                placeholder="Qty"
                                class="field pr-12"
                                :aria-label="`Quantity ${i + 1}`"
                            />
                            <span class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 text-xs text-slate-600">{{ unitFor(line.inventory_item_id) }}</span>
                        </div>
                        <p v-if="error(`items.${i}.quantity`)" class="mt-1 text-sm text-red-700" role="alert">{{ error(`items.${i}.quantity`) }}</p>
                    </div>
                    <button
                        type="button"
                        class="grid h-11 w-9 shrink-0 place-items-center rounded-lg text-slate-500 hover:text-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light disabled:opacity-30"
                        :disabled="form.items.length === 1"
                        aria-label="Remove item"
                        @click="form.items.splice(i, 1)"
                    >
                        <Trash2 class="h-4 w-4" />
                    </button>
                </div>
            </div>
            <p v-if="error('items')" class="text-sm text-red-700" role="alert">{{ error('items') }}</p>
            <p v-if="error('request')" class="text-sm text-red-700" role="alert">{{ error('request') }}</p>
            <button type="button" class="inline-flex items-center gap-1 rounded text-sm font-semibold text-forest-light hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light" @click="form.items.push(blank())">
                <Plus class="h-4 w-4" /> Add another item
            </button>
        </div>

        <div>
            <label for="req-notes" class="mb-1 block text-sm font-semibold text-slate-800">Notes (optional)</label>
            <textarea id="req-notes" v-model="form.notes" rows="3" class="field" placeholder="Reason, urgency, supplier…" />
            <p v-if="form.errors.notes" class="mt-1 text-sm text-red-700" role="alert">{{ form.errors.notes }}</p>
        </div>

        <button type="submit" class="btn btn-primary">{{ submitLabel }}</button>

        <ConfirmDialog v-model:open="confirming" title="Send this request?" description="It will go to the Controller for approval." confirm-label="Yes, send" :busy="form.processing" @confirm="submit">
            <SummaryList :rows="summary" />
        </ConfirmDialog>
    </form>
</template>
