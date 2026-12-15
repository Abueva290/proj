<script setup lang="ts">
import BranchLocation from '@/components/ui-kit/BranchLocation.vue';
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import StatusBadge from '@/components/ui-kit/StatusBadge.vue';
import StockMeter from '@/components/ui-kit/StockMeter.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import type { OverviewItem, SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { Search, SearchX } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    items: OverviewItem[];
    categories: string[];
    counts: { in: number; low: number; out: number; total_items: number };
}>();

const search = ref('');
const category = ref('');
const branch = ref('');
const branches = computed(() => usePage<SharedData>().props.branches);
const health = defineModel<string>('health', { default: '' });

const filtered = computed(() => {
    const term = search.value.trim().toLowerCase();
    return props.items
        .filter((i) => (!term || i.name.toLowerCase().includes(term)) && (!category.value || i.category === category.value) && (!branch.value || i.branch === branch.value) && (!health.value || i.status === health.value))
        .sort((a, b) => a.qty_on_hand / Math.max(a.reorder_level, 1) - b.qty_on_hand / Math.max(b.reorder_level, 1));
});
const filtering = computed(() => !!(search.value || category.value || branch.value || health.value));
function clearFilters() {
    search.value = category.value = branch.value = health.value = '';
}

const total = computed(() => Math.max(props.counts.total_items, 1));
const segments = computed(() => [
    { key: 'In Stock', label: 'In stock', count: props.counts.in, bar: 'bg-emerald-600', dot: 'bg-emerald-600' },
    { key: 'Low Stock', label: 'Low', count: props.counts.low, bar: 'bg-orange-500', dot: 'bg-orange-500' },
    { key: 'Out of Stock', label: 'Out', count: props.counts.out, bar: 'bg-red-600', dot: 'bg-red-600' },
]);
</script>

<template>
    <TableCard id="stock-health" class="scroll-mt-4" title="Stock Health" subtitle="Bars show quantity on hand; the tick marks the reorder level.">
        <template #toolbar>
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative min-w-44 flex-1">
                    <label for="stock-search" class="sr-only">Search items</label>
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                    <input id="stock-search" v-model="search" type="search" placeholder="Search items" class="field-sm w-full pl-9" />
                </div>
                <div>
                    <label for="stock-branch-filter" class="sr-only">Branch</label>
                    <select id="stock-branch-filter" v-model="branch" class="field-sm">
                        <option value="">All branches</option>
                        <option v-for="b in branches" :key="b.id">{{ b.name }}</option>
                    </select>
                </div>
                <div>
                    <label for="stock-category" class="sr-only">Category</label>
                    <select id="stock-category" v-model="category" class="field-sm">
                        <option value="">All categories</option>
                        <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
                    </select>
                </div>
                <div>
                    <label for="stock-health" class="sr-only">Stock status</label>
                    <select id="stock-health" v-model="health" class="field-sm">
                        <option value="">Any status</option>
                        <option>In Stock</option>
                        <option>Low Stock</option>
                        <option>Out of Stock</option>
                    </select>
                </div>
            </div>
        </template>

        <div class="border-b border-slate-200 px-5 py-4">
            <div class="flex h-3 w-full overflow-hidden rounded-full bg-slate-100" role="img" :aria-label="`${counts.in} in stock, ${counts.low} low, ${counts.out} out of stock`">
                <div v-for="s in segments" :key="s.key" :class="s.bar" :style="{ width: `${(s.count / total) * 100}%` }" />
            </div>
            <ul class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-xs text-slate-700">
                <li v-for="s in segments" :key="s.key" class="flex items-center gap-1.5">
                    <span :class="['h-2 w-2 rounded-full', s.dot]" aria-hidden="true" /> {{ s.label }}: <b class="tabular-nums text-slate-900">{{ s.count }}</b>
                </li>
            </ul>
        </div>

        <table v-if="filtered.length" class="data-table">
            <caption class="sr-only">Stock levels by item</caption>
            <thead>
                <tr>
                    <th scope="col">Item</th>
                    <th scope="col">Branch / location</th>
                    <th scope="col" class="min-w-36">Level</th>
                    <th scope="col" class="num">On hand</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="i in filtered" :key="i.id">
                    <td>
                        <p class="font-semibold text-slate-900">{{ i.name }}</p>
                        <p class="text-xs text-slate-600">{{ i.category }}</p>
                    </td>
                    <td><BranchLocation :branch="i.branch" :location="i.location" /></td>
                    <td><StockMeter :qty="i.qty_on_hand" :reorder="i.reorder_level" :status="i.status" :label="i.name" /></td>
                    <td class="num text-slate-800">
                        {{ i.qty_on_hand }} {{ i.unit }}
                        <span class="block text-xs text-slate-600">min {{ i.reorder_level }}</span>
                    </td>
                    <td><StatusBadge :status="i.status" /></td>
                </tr>
            </tbody>
        </table>
        <EmptyState v-else :icon="SearchX" :title="filtering ? 'No items match your filters' : 'No inventory items yet'" :text="filtering ? 'Try a different search or clear the filters.' : 'Items added by the controller will show up here.'">
            <button v-if="filtering" class="btn btn-secondary" @click="clearFilters">Clear filters</button>
        </EmptyState>
    </TableCard>
</template>
