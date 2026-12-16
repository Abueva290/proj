<script setup lang="ts">
import ConfirmDialog from '@/components/ui-kit/ConfirmDialog.vue';
import SummaryList from '@/components/ui-kit/SummaryList.vue';
import { num } from '@/lib/format';
import type { InventoryRequestRow } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { CheckCircle2, RotateCcw, XCircle } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{ request: InventoryRequestRow; intent?: 'approve' | 'reject' | null }>();
const emit = defineEmits<{ done: [] }>();

const approve = useForm({
    remarks: '',
    items: props.request.items.map((l) => ({ id: l.id, quantity: l.quantity as number | '' })),
});
const reject = useForm({ reason: '' });

const confirming = ref<'approve' | 'reject' | null>(props.intent === 'reject' ? 'reject' : null);

const changed = (i: number) => approve.items[i].quantity !== props.request.items[i].quantity;
const adjustedCount = computed(() => approve.items.filter((_, i) => changed(i)).length);
const nothingApproved = computed(() => approve.items.every((l) => !l.quantity));

const summary = computed(() =>
    props.request.items.map((l, i) => ({
        label: l.name,
        value: changed(i) ? `${num(l.quantity)} → ${num(Number(approve.items[i].quantity))} ${l.unit}` : `${num(l.quantity)} ${l.unit}`,
    })),
);

const error = (key: string) => (approve.errors as Record<string, string | undefined>)[key];

function resetQuantities() {
    props.request.items.forEach((l, i) => (approve.items[i].quantity = l.quantity));
}

function submitApprove() {
    approve.post(`/approval/${props.request.id}/approve`, {
        preserveScroll: true,
        onSuccess: () => emit('done'),
        onFinish: () => (confirming.value = null),
    });
}

function submitReject() {
    reject.post(`/approval/${props.request.id}/reject`, {
        preserveScroll: true,
        onSuccess: () => {
            confirming.value = null;
            emit('done');
        },
    });
}
</script>

<template>
    <div>
    <form class="space-y-4" @submit.prevent="confirming = 'approve'">
        <div>
            <div class="mb-2 flex min-h-6 items-center justify-between gap-3">
                <h3 class="text-sm font-semibold text-slate-800">Quantity to approve</h3>
                <button v-if="adjustedCount" type="button" class="inline-flex items-center gap-1 rounded text-sm font-semibold text-emerald-800 hover:underline" @click="resetQuantities">
                    <RotateCcw class="h-3.5 w-3.5" aria-hidden="true" /> Reset to requested
                </button>
            </div>
            <div class="overflow-x-auto rounded-lg border border-slate-200">
                <table class="data-table">
                    <caption class="sr-only">Adjust the quantity to approve for each item</caption>
                    <thead>
                        <tr>
                            <th scope="col">Item</th>
                            <th scope="col" class="num">On hand</th>
                            <th scope="col" class="num">Requested</th>
                            <th scope="col" class="num">Approve</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(line, i) in request.items" :key="line.id">
                            <td>
                                <label :for="`approve-qty-${line.id}`" class="font-semibold text-slate-900">{{ line.name }}</label>
                                <p class="text-xs text-slate-600">{{ line.location ?? 'No location set' }}</p>
                            </td>
                            <td class="num text-slate-700">{{ num(line.on_hand) }} {{ line.unit }}</td>
                            <td class="num text-slate-700">{{ num(line.quantity) }} {{ line.unit }}</td>
                            <td class="num">
                                <span class="inline-flex items-center gap-2">
                                    <input
                                        :id="`approve-qty-${line.id}`"
                                        v-model="approve.items[i].quantity"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        required
                                        :class="['field-sm w-24 text-right tabular-nums', changed(i) ? '!border-amber-500 !bg-amber-50' : '']"
                                    />
                                    <span class="w-8 text-left text-xs text-slate-600">{{ line.unit }}</span>
                                </span>
                                <p v-if="error(`items.${i}.quantity`)" class="mt-1 whitespace-normal text-xs text-red-700" role="alert">{{ error(`items.${i}.quantity`) }}</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="mt-2 text-sm text-slate-600">Change a quantity to approve more or less than requested. Enter 0 to leave an item out.</p>
            <p v-if="error('items') || error('request')" class="mt-1 text-sm text-red-700" role="alert">{{ error('items') ?? error('request') }}</p>
        </div>

        <div>
            <label :for="`approve-remarks-${request.id}`" class="mb-1 block text-sm font-semibold text-slate-800">Remarks for the requester (optional)</label>
            <textarea :id="`approve-remarks-${request.id}`" v-model="approve.remarks" rows="2" maxlength="500" class="field" placeholder="For example: delivery expected on Friday" />
            <p v-if="approve.errors.remarks" class="mt-1 text-sm text-red-700" role="alert">{{ approve.errors.remarks }}</p>
        </div>

        <div class="flex flex-wrap justify-end gap-2">
            <button v-if="request.status === 'pending'" type="button" class="btn btn-danger" @click="confirming = 'reject'"><XCircle class="h-4 w-4" aria-hidden="true" /> Reject</button>
            <button type="submit" class="btn btn-success" :disabled="nothingApproved">
                <CheckCircle2 class="h-4 w-4" aria-hidden="true" /> {{ request.status === 'rejected' ? 'Approve anyway' : 'Approve' }}
            </button>
        </div>
    </form>

    <ConfirmDialog
        :open="confirming === 'approve'"
        :title="`Approve ${request.request_code}?`"
        :description="adjustedCount ? `You adjusted ${adjustedCount} item${adjustedCount === 1 ? '' : 's'}. These quantities will be sent for delivery.` : 'These quantities will be sent for delivery.'"
        confirm-label="Yes, approve"
        tone="success"
        :busy="approve.processing"
        @update:open="(v) => !v && (confirming = null)"
        @confirm="submitApprove"
    >
        <SummaryList :rows="summary" />
    </ConfirmDialog>

    <ConfirmDialog
        :open="confirming === 'reject'"
        :title="`Reject ${request.request_code}?`"
        description="Stock will not change. The requester will see your reason."
        confirm-label="Yes, reject"
        tone="danger"
        :busy="reject.processing"
        @update:open="(v) => !v && (confirming = null)"
        @confirm="submitReject"
    >
        <div>
            <label :for="`reject-reason-${request.id}`" class="mb-1 block text-sm font-semibold text-slate-800">Reason for rejection</label>
            <textarea :id="`reject-reason-${request.id}`" v-model="reject.reason" rows="3" maxlength="500" class="field" />
            <p v-if="reject.errors.reason" class="mt-1 text-sm text-red-700" role="alert">{{ reject.errors.reason }}</p>
        </div>
    </ConfirmDialog>
    </div>
</template>
