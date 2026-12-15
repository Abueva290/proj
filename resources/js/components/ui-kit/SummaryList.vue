<script setup lang="ts">
defineProps<{ rows: { label: string; value: string | number; strong?: boolean }[] }>();
</script>

<template>
    <dl class="divide-y divide-slate-100 rounded-lg border border-slate-200 text-sm">
        <div v-for="r in rows" :key="r.label" class="flex items-baseline justify-between gap-6 px-4 py-2.5">
            <dt class="text-slate-600">{{ r.label }}</dt>
            <dd :class="['min-w-0 break-words text-right tabular-nums text-slate-900', r.strong ? 'text-base font-bold' : 'font-semibold']">{{ r.value }}</dd>
        </div>
    </dl>
</template>
