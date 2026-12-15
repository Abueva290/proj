<script setup lang="ts">
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import { peso } from '@/lib/format';
import type { FlowDay } from '@/types';
import { Link } from '@inertiajs/vue3';
import { ChartColumn } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{ days: FlowDay[] }>();

const range = ref<7 | 30>(7);
const shown = computed(() => props.days.slice(-range.value));
const total = (key: 'in' | 'out' | 'unpriced') => shown.value.reduce((t, d) => t + d[key], 0);
const unpriced = computed(() => total('unpriced'));

const series = computed(() => [
    { key: 'in' as const, label: 'Stock in', color: 'bg-emerald-600', total: total('in') },
    { key: 'out' as const, label: 'Stock out', color: 'bg-orange-600', total: total('out') },
]);

/** A clean axis: steps of 1, 2 or 5 times a power of ten. */
const axis = computed(() => {
    const max = Math.max(...shown.value.flatMap((d) => [d.in, d.out]), 1);
    const rough = max / 4;
    const power = 10 ** Math.floor(Math.log10(rough));
    const step = [1, 2, 5, 10].map((n) => n * power).find((n) => n >= rough) ?? rough;
    const count = Math.ceil(max / step);
    return { top: step * count, ticks: Array.from({ length: count + 1 }, (_, i) => step * i) };
});
const compact = new Intl.NumberFormat('en-PH', { notation: 'compact', maximumFractionDigits: 1 });
const tick = (v: number) => `₱${axis.value.top >= 10000 ? compact.format(v) : v.toLocaleString('en-PH')}`;

const parse = (date: string) => new Date(`${date}T00:00:00`);
const shortDay = (date: string) => parse(date).toLocaleDateString('en-PH', { month: 'short', day: 'numeric' });
const longDay = (date: string) => parse(date).toLocaleDateString('en-PH', { weekday: 'long', month: 'long', day: 'numeric' });
// 30 labels would overlap, so the longer range names every fifth day, counted back from today.
const labelled = (i: number) => range.value === 7 || (shown.value.length - 1 - i) % 5 === 0;

// Phones have room for about half of the labels.
const wideOnly = (i: number) => (shown.value.length - 1 - i) % (range.value === 7 ? 2 : 10) !== 0;

const active = ref<number | null>(null);
const tipSide = (i: number) => (i < shown.value.length / 3 ? 'left-0' : i > (shown.value.length * 2) / 3 ? 'right-0' : 'left-1/2 -translate-x-1/2');

const reportUrl = computed(() => `/reports?type=movement&from=${shown.value[0]?.date}&to=${shown.value[shown.value.length - 1]?.date}`);
</script>

<template>
    <TableCard title="Stock In vs Stock Out" subtitle="Cost per day. Stock in includes approved requests.">
        <template #actions>
            <div class="inline-flex rounded-lg border border-slate-300 p-0.5" role="group" aria-label="Chart period">
                <button
                    v-for="r in [7, 30] as const"
                    :key="r"
                    type="button"
                    :aria-pressed="range === r"
                    :class="['rounded-md px-3 py-1.5 text-sm font-semibold transition-colors', range === r ? 'bg-forest-light text-white' : 'text-slate-700 hover:bg-slate-100']"
                    @click="range = r"
                >{{ r }} days</button>
            </div>
        </template>

        <div v-if="total('in') + total('out') > 0" class="p-5">
            <ul class="mb-5 flex flex-wrap gap-x-8 gap-y-2">
                <li v-for="s in series" :key="s.key" class="flex items-center gap-2 text-sm text-slate-700">
                    <span :class="['h-3 w-3 rounded-sm', s.color]" aria-hidden="true" /> {{ s.label }} <b class="text-base text-slate-900">{{ peso(s.total) }}</b>
                </li>
            </ul>

            <div class="flex gap-3">
                <div class="relative h-52 w-12 shrink-0 text-right text-xs tabular-nums text-slate-600" aria-hidden="true">
                    <span v-for="t in axis.ticks" :key="t" class="absolute right-0 translate-y-1/2" :style="{ bottom: `${(t / axis.top) * 100}%` }">{{ tick(t) }}</span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="relative h-52">
                        <div v-for="t in axis.ticks" :key="t" :class="['absolute inset-x-0 border-t', t === 0 ? 'border-slate-400' : 'border-slate-200']" :style="{ bottom: `${(t / axis.top) * 100}%` }" aria-hidden="true" />
                        <div class="absolute inset-0 flex" role="list" aria-label="Stock in and stock out per day">
                            <div
                                v-for="(d, i) in shown"
                                :key="d.date"
                                role="listitem"
                                :tabindex="d.in || d.out ? 0 : undefined"
                                :aria-label="`${longDay(d.date)}: stock in ${peso(d.in)}, stock out ${peso(d.out)}`"
                                :class="['relative flex h-full min-w-0 flex-1 items-end justify-center gap-0.5 rounded-t', active === i ? 'bg-slate-900/5' : '']"
                                @pointerenter="active = i"
                                @pointerleave="active = null"
                                @focus="active = i"
                                @blur="active = null"
                            >
                                <div v-for="s in series" :key="s.key" :class="['w-2/5 max-w-6 rounded-t', s.color]" :style="{ height: `${(d[s.key] / axis.top) * 100}%`, minHeight: d[s.key] ? '2px' : '0' }" />

                                <div v-if="active === i" :class="['pointer-events-none absolute top-0 z-10 w-max rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm shadow-lg', tipSide(i)]">
                                    <p class="mb-1 font-semibold text-slate-900">{{ longDay(d.date) }}</p>
                                    <p v-for="s in series" :key="s.key" class="flex items-center gap-2 text-slate-600">
                                        <span :class="['h-0.5 w-3', s.color]" aria-hidden="true" /> <b class="tabular-nums text-slate-900">{{ peso(d[s.key]) }}</b> {{ s.label.toLowerCase() }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-2 flex h-4 text-xs text-slate-600" aria-hidden="true">
                        <div v-for="(d, i) in shown" :key="d.date" class="relative min-w-0 flex-1">
                            <span v-if="labelled(i)" :class="['absolute whitespace-nowrap', wideOnly(i) ? 'max-sm:hidden' : '', i === shown.length - 1 && range === 30 ? 'right-0' : 'left-1/2 -translate-x-1/2']">{{ shortDay(d.date) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <EmptyState v-else :title="`No priced stock movement in the last ${range} days`" text="Stock in, stock out and approved requests will be charted here." :icon="ChartColumn" />

        <template #footer>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <Link :href="reportUrl" class="font-semibold text-emerald-800 hover:underline">View as a table</Link>
                <span v-if="unpriced" class="text-slate-600">{{ unpriced }} {{ unpriced === 1 ? 'entry has' : 'entries have' }} no price and {{ unpriced === 1 ? 'is' : 'are' }} not counted.</span>
            </div>
        </template>
    </TableCard>
</template>
