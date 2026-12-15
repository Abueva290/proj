<script setup lang="ts">
import CategoryValueChart from '@/components/charts/CategoryValueChart.vue';
import StockFlowChart from '@/components/charts/StockFlowChart.vue';
import ApprovalQueue from '@/components/dashboard/ApprovalQueue.vue';
import LowStockList from '@/components/dashboard/LowStockList.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import StatCard from '@/components/ui-kit/StatCard.vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';
import { daysSince, firstName } from '@/lib/format';
import type { DashboardCharts, InventoryRequestRow, SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { AlertTriangle, CheckCircle2, Clock, XCircle } from 'lucide-vue-next';
import { computed } from 'vue';

defineProps<{
    charts: DashboardCharts;
    stats: { pending: number; oldest_pending_date: string | null; approved_today: number; rejected: number; low_stock: number };
    queue: InventoryRequestRow[];
    lowStock: { id: number; name: string; branch: string | null; location: string | null; qty_on_hand: number; unit: string; status: string }[];
}>();

const user = computed(() => usePage<SharedData>().props.auth.user);
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <PageHeader title="Dashboard" :subtitle="`Welcome back, ${firstName(user?.name ?? '')}. ${stats.pending ? `${stats.pending} request${stats.pending === 1 ? '' : 's'} need your decision.` : 'You are all caught up.'}`">
            <Link href="/approval" class="btn btn-secondary">All approvals</Link>
            <Link href="/inventory-records" class="btn btn-secondary">Inventory records</Link>
        </PageHeader>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard label="Pending Approvals" :value="stats.pending" :icon="Clock" tone="amber" highlight :hint="stats.oldest_pending_date ? `Oldest waiting ${daysSince(stats.oldest_pending_date)}d` : 'Queue is empty'" href="/approval?status=pending" />
            <StatCard label="Approved Today" :value="stats.approved_today" :icon="CheckCircle2" tone="emerald" hint="Stock updated" href="/approval?status=approved&reviewed=today" />
            <StatCard label="Rejected" :value="stats.rejected" :icon="XCircle" tone="rose" hint="Last 30 days" href="/approval?status=rejected&reviewed=30d" />
            <StatCard label="Needs Restocking" :value="stats.low_stock" :icon="AlertTriangle" tone="orange" :highlight="stats.low_stock > 0" hint="Low or out of stock" href="/inventory-records?status=restock" />
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-[3fr_2fr]">
            <StockFlowChart :days="charts.flow" />
            <CategoryValueChart :categories="charts.categories" />
        </div>

        <div class="mt-6 grid gap-6 2xl:grid-cols-[2fr_1fr]">
            <ApprovalQueue :queue="queue" :pending="stats.pending" />
            <LowStockList :items="lowStock" />
        </div>
    </AuthenticatedLayout>
</template>
