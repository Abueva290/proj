<script setup lang="ts">
import ConfirmDialog from '@/components/ui-kit/ConfirmDialog.vue';
import SummaryList from '@/components/ui-kit/SummaryList.vue';
import { num } from '@/lib/format';
import type { InventoryRequestRow } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { PackageCheck } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{ request: InventoryRequestRow; small?: boolean }>();

const confirming = ref(false);
const form = useForm({});
const error = computed(() => Object.values(form.errors as Record<string, string>)[0]);
const lines = computed(() => props.request.items.filter((l) => l.quantity_approved).map((l) => ({ label: l.name, value: `+${num(l.quantity_approved)} ${l.unit}` })));

const receive = () => form.post(`/deliveries/${props.request.id}/receive`, { preserveScroll: true, onSuccess: () => (confirming.value = false) });
</script>

<template>
    <button type="button" :class="['btn btn-success', small && 'btn-sm']" :aria-label="`Mark ${request.request_code} as received`" @click="confirming = true">
        <PackageCheck class="h-4 w-4" aria-hidden="true" /> Mark as received
    </button>
    <ConfirmDialog v-model:open="confirming" :title="`Receive ${request.request_code}?`" :description="`Check that the items arrived at ${request.branch}. They are added to stock as soon as you confirm.`" confirm-label="Yes, received" tone="success" :busy="form.processing" @confirm="receive">
        <SummaryList :rows="lines" />
        <p v-if="error" class="text-sm text-red-700" role="alert">{{ error }}</p>
    </ConfirmDialog>
</template>
