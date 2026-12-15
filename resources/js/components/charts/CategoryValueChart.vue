<script setup lang="ts">
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import { peso } from '@/lib/format';
import type { CategoryValue } from '@/types';
import { Link } from '@inertiajs/vue3';
import { ChartColumn } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{ categories: CategoryValue[] }>();

const total = computed(() => props.categories.reduce((t, c) => t + c.value, 0));
const max = computed(() => Math.max(...props.categories.map((c) => c.value), 1));
const share = (v: number) => `${Math.round((v / Math.max(total.value, 1)) * 100)}%`;
</script>

<template>
    <TableCard title="Stock Value by Category" subtitle="Quantity on hand × unit price">
        <ul v-if="total > 0" class="space-y-1 p-3">
            <li v-for="c in categories" :key="c.id">
                <Link
                    :href="`/reports?type=stock&category=${c.id}`"
                    :title="`${share(c.value)} of the total, ${c.items} ${c.items === 1 ? 'item' : 'items'}`"
                    :aria-label="`${c.name}: ${peso(c.value)}, ${share(c.value)} of the total. Open report`"
                    class="group block rounded-lg px-2 py-2.5 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light"
                >
                    <span class="flex items-baseline justify-between gap-3 text-sm">
                        <span class="font-semibold text-slate-900">{{ c.name }}</span>
                        <span class="font-semibold tabular-nums text-slate-900">{{ peso(c.value) }}</span>
                    </span>
                    <span class="mt-1.5 block h-3" aria-hidden="true">
                        <span class="block h-full rounded-r bg-emerald-600 group-hover:bg-emerald-700" :style="{ width: `${(c.value / max) * 100}%` }" />
                    </span>
                </Link>
            </li>
        </ul>
        <EmptyState v-else title="No stock value yet" text="Add unit prices to your items to see this chart." :icon="ChartColumn" />
        <template #footer>
            <div class="flex items-center justify-between gap-2"><span class="text-slate-600">Total stock value</span><b class="text-slate-900">{{ peso(total) }}</b></div>
        </template>
    </TableCard>
</template>
