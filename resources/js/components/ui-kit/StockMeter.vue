<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ qty: number; reorder: number; status: string; label: string }>();

const percent = computed(() => {
    const full = Math.max(props.reorder, 1) * 2;
    return Math.max(0, Math.min(100, (props.qty / full) * 100));
});
const color = computed(() =>
    props.status === 'Out of Stock' ? 'bg-red-600' : props.status === 'Low Stock' ? 'bg-orange-500' : 'bg-emerald-600',
);
</script>

<template>
    <div
        class="relative h-2 w-full rounded-full bg-slate-100"
        role="progressbar"
        :aria-label="`${label} stock level`"
        aria-valuemin="0"
        :aria-valuemax="Math.max(reorder, 1) * 2"
        :aria-valuenow="qty"
        :aria-valuetext="`${qty} on hand, reorder level ${reorder}`"
    >
        <div :class="['h-full rounded-full transition-all', color]" :style="{ width: `${percent}%` }" />
        <span class="absolute left-1/2 top-[-3px] h-[14px] w-px bg-slate-400" aria-hidden="true" title="Reorder level" />
    </div>
</template>
