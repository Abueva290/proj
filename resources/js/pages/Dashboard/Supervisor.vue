<script setup lang="ts">
import CategoryValueChart from '@/components/charts/CategoryValueChart.vue';
import StockFlowChart from '@/components/charts/StockFlowChart.vue';
import MovementTable from '@/components/dashboard/MovementTable.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import RequestDetailModal from '@/components/requests/RequestDetailModal.vue';
import RequestList from '@/components/dashboard/RequestList.vue';
import StatCard from '@/components/ui-kit/StatCard.vue';
import StockHealthTable from '@/components/dashboard/StockHealthTable.vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';
import { firstName } from '@/lib/format';
import type { DashboardCharts, InventoryRequestRow, OverviewItem, SharedData, StockMovement } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { AlertTriangle, Boxes, ClipboardList, PackageX, Plus } from 'lucide-vue-next';
import { computed, nextTick, ref } from 'vue';

defineProps<{
    charts: DashboardCharts;
    stats: { total_items: number; low: number; out: number; in: number; my_pending: number };
    items: OverviewItem[];
    categories: string[];
    movements: StockMovement[];
    myRequests: InventoryRequestRow[];
}>();

const user = computed(() => usePage<SharedData>().props.auth.user);
const health = ref('');

// The stock KPIs filter the Stock Health table below and bring it into view.
async function showStock(status: string) {
    health.value = status;
    await nextTick();
    document.getElementById('stock-health')?.scrollIntoView({ behavior: 'smooth' });
}

const selected = ref<InventoryRequestRow | null>(null);
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <PageHeader title="Dashboard" :subtitle="`Welcome back, ${firstName(user?.name ?? '')}. Here is how stock looks right now in every branch.`">
            <Link href="/inventory-requests" class="btn btn-primary"><Plus class="h-4 w-4" aria-hidden="true" /> New Request</Link>
        </PageHeader>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard label="Total Items" :value="stats.total_items" :icon="Boxes" tone="sky" :hint="`${stats.in} fully stocked`" @select="showStock('')" />
            <StatCard label="Low Stock" :value="stats.low" :icon="AlertTriangle" tone="orange" :highlight="stats.low > 0" :hint="stats.low ? 'Request more' : 'No low-stock items'" @select="showStock('Low Stock')" />
            <StatCard label="Out of Stock" :value="stats.out" :icon="PackageX" tone="rose" :highlight="stats.out > 0" :hint="stats.out ? 'Restock now' : 'Nothing is out'" @select="showStock('Out of Stock')" />
            <StatCard label="Pending Requests" :value="stats.my_pending" :icon="ClipboardList" tone="amber" hint="Awaiting review" href="/inventory-requests?status=pending" />
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-[3fr_2fr]">
            <StockFlowChart :days="charts.flow" />
            <CategoryValueChart :categories="charts.categories" />
        </div>

        <div class="mt-6 grid gap-6 2xl:grid-cols-[3fr_2fr]">
            <StockHealthTable v-model:health="health" :items="items" :categories="categories" :counts="stats" />
            <RequestList :rows="myRequests" @view="selected = $event" />
        </div>

        <div class="mt-6">
            <MovementTable :rows="movements" />
        </div>

        <RequestDetailModal :request="selected" @close="selected = null" />
    </AuthenticatedLayout>
</template>
