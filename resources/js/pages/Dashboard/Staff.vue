<script setup lang="ts">
import ActivityList from '@/components/dashboard/ActivityList.vue';
import Modal from '@/components/ui-kit/Modal.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import QuickActions from '@/components/dashboard/QuickActions.vue';
import RequestDetailModal from '@/components/requests/RequestDetailModal.vue';
import RequestForm from '@/components/forms/RequestForm.vue';
import StatCard from '@/components/ui-kit/StatCard.vue';
import SubmissionsTable from '@/components/dashboard/SubmissionsTable.vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';
import { firstName } from '@/lib/format';
import type { InventoryRequestRow, ItemOption, SharedData, StockMovement } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import { Clock, FileText, Truck, XCircle } from 'lucide-vue-next';
import { computed, ref } from 'vue';

defineProps<{
    stats: { submitted: number; this_week: number; pending: number; for_delivery: number; rejected: number };
    recent: InventoryRequestRow[];
    activity: StockMovement[];
    items: ItemOption[];
    nextCode: string;
}>();

const user = computed(() => usePage<SharedData>().props.auth.user);
const entryOpen = ref(false);
const selected = ref<InventoryRequestRow | null>(null);
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <PageHeader title="Dashboard" :subtitle="`Welcome back, ${firstName(user?.name ?? '')}. Here is your data-entry activity.`" />

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard label="Total Submitted" :value="stats.submitted" :icon="FileText" tone="sky" :hint="`${stats.this_week} this week`" href="/encoding#encoded" />
            <StatCard label="Pending Review" :value="stats.pending" :icon="Clock" tone="amber" :highlight="stats.pending > 0" hint="Awaiting review" href="/encoding?status=pending#encoded" />
            <StatCard label="For Delivery" :value="stats.for_delivery" :icon="Truck" tone="emerald" :hint="stats.for_delivery ? 'Receive when it arrives' : 'Nothing on the way'" href="/deliveries" />
            <StatCard label="Rejected" :value="stats.rejected" :icon="XCircle" tone="rose" :highlight="stats.rejected > 0" :hint="stats.rejected ? 'Review and resubmit' : 'Nothing to fix'" href="/encoding?status=rejected#encoded" />
        </div>

        <QuickActions class="mt-6" :next-code="nextCode" @new-entry="entryOpen = true" />

        <div class="mt-6 grid gap-6 lg:grid-cols-[3fr_2fr]">
            <SubmissionsTable :rows="recent" @view="selected = $event" @new-entry="entryOpen = true" />
            <ActivityList :entries="activity" />
        </div>

        <Modal v-model:open="entryOpen" title="New Entry" :description="`Request ${nextCode} will be sent to the Controller for approval.`">
            <RequestForm :items="items" action="/encoding" submit-label="Submit for Approval" @saved="entryOpen = false" />
        </Modal>
        <RequestDetailModal :request="selected" @close="selected = null" />
    </AuthenticatedLayout>
</template>
