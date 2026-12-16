<script setup lang="ts">
import { statusLabel } from '@/lib/format';
import { computed } from 'vue';

// Badges are only for the current status of a record: a request, an item's stock level or an email.
const props = defineProps<{ status: string }>();

const BLUE = 'bg-sky-100 text-sky-900';
const GREEN = 'bg-emerald-100 text-emerald-800';
const AMBER = 'bg-amber-100 text-amber-900';
const RED = 'bg-red-100 text-red-800';

const styles: Record<string, string> = {
    pending: AMBER,
    approved: BLUE,
    received: GREEN,
    rejected: RED,
    'in stock': GREEN,
    'low stock': AMBER,
    'out of stock': RED,
    sent: GREEN,
    sending: AMBER,
    failed: RED,
};

const style = computed(() => styles[props.status.toLowerCase()] ?? 'bg-slate-100 text-slate-800');
const label = computed(() => statusLabel(props.status));
</script>

<template>
    <span :class="['inline-flex min-w-[6.75rem] justify-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold', style]">{{ label }}</span>
</template>
