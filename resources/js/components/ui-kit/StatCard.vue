<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';
import type { Component } from 'vue';
import { computed } from 'vue';

type Tone = 'emerald' | 'amber' | 'rose' | 'sky' | 'orange' | 'slate';

const props = withDefaults(
    defineProps<{
        label: string;
        value: number | string;
        icon: Component;
        tone?: Tone;
        hint?: string;
        href?: string;
        highlight?: boolean;
        active?: boolean;
    }>(),
    { tone: 'slate' },
);
defineEmits<{ select: [] }>();

const tones: Record<Tone, { icon: string; hint: string; ring: string }> = {
    emerald: { icon: 'bg-emerald-100 text-emerald-700', hint: 'text-emerald-800', ring: 'border-emerald-300 bg-emerald-50' },
    amber: { icon: 'bg-amber-100 text-amber-700', hint: 'text-amber-800', ring: 'border-amber-300 bg-amber-50' },
    rose: { icon: 'bg-red-100 text-red-800', hint: 'text-red-800', ring: 'border-red-300 bg-red-50' },
    sky: { icon: 'bg-sky-100 text-sky-700', hint: 'text-sky-800', ring: 'border-sky-300 bg-sky-50' },
    orange: { icon: 'bg-orange-100 text-orange-700', hint: 'text-orange-800', ring: 'border-orange-300 bg-orange-50' },
    slate: { icon: 'bg-slate-100 text-slate-600', hint: 'text-slate-600', ring: 'border-slate-300 bg-slate-50' },
};
const t = computed(() => tones[props.tone]);
</script>

<template>
    <component
        :is="href ? Link : 'button'"
        :href="href"
        :type="href ? undefined : 'button'"
        :aria-label="`${label}: ${value}. View details`"
        :class="[
            'group card flex h-full w-full flex-col p-5 text-left transition hover:-translate-y-0.5 hover:border-forest-light hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light',
            highlight ? t.ring : '',
            active ? '!border-forest-light ring-1 ring-forest-light print:ring-0' : '',
        ]"
        @click="$emit('select')"
    >
        <div class="flex w-full items-start justify-between gap-3">
            <div>
                <p class="text-sm font-medium text-slate-700">{{ label }}</p>
                <p :class="['mt-1 font-bold tabular-nums tracking-tight text-slate-900', typeof value === 'string' ? 'text-2xl leading-9' : 'text-3xl']">{{ value }}</p>
            </div>
            <span :class="['grid h-11 w-11 shrink-0 place-items-center rounded-xl', t.icon]">
                <component :is="icon" class="h-5 w-5" aria-hidden="true" />
            </span>
        </div>
        <div class="mt-auto flex w-full items-center justify-between gap-2 pt-3 text-xs font-semibold">
            <span :class="t.hint">{{ hint }}</span>
            <span class="inline-flex shrink-0 items-center text-slate-600 print:hidden group-hover:text-forest-light">View <ChevronRight class="h-4 w-4" aria-hidden="true" /></span>
        </div>
    </component>
</template>
