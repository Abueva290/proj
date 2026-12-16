<script setup lang="ts">
import StockForm from '@/components/forms/StockForm.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import RecentEntries from '@/components/stock/RecentEntries.vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';
import type { ItemOption, StockTransactionRow, SupplierOption } from '@/types';
import { Head } from '@inertiajs/vue3';

defineProps<{ items: ItemOption[]; suppliers: SupplierOption[]; transactions: StockTransactionRow[] }>();
</script>

<template>
    <Head title="Stock In" />

    <AuthenticatedLayout>
        <PageHeader title="Stock In" subtitle="Log stock bought without a request. For approved requests, use Deliveries instead so the stock is not counted twice." />

        <div class="grid items-start gap-6 xl:grid-cols-2">
            <StockForm mode="in" :items="items" :suppliers="suppliers" />
            <RecentEntries title="Recent Stock In Entries" direction="in" :entries="transactions" />
        </div>
    </AuthenticatedLayout>
</template>
