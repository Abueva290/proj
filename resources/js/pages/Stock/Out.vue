<script setup lang="ts">
import StockForm from '@/components/forms/StockForm.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import RecentEntries from '@/components/stock/RecentEntries.vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';
import type { ItemOption, StockTransactionRow } from '@/types';
import { Head } from '@inertiajs/vue3';

defineProps<{ items: ItemOption[]; transactions: StockTransactionRow[] }>();
</script>

<template>
    <Head title="Stock Out" />

    <AuthenticatedLayout>
        <PageHeader title="Stock Out" subtitle="Record kitchen usage, spoilage, or anything taken out of stock." />

        <div class="grid items-start gap-6 xl:grid-cols-2">
            <StockForm mode="out" :items="items" />
            <RecentEntries title="Recent Stock Out Entries" direction="out" :entries="transactions" />
        </div>
    </AuthenticatedLayout>
</template>
