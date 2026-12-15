<script setup lang="ts">
import PageHeader from '@/components/layout/PageHeader.vue';
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import Pagination from '@/components/ui-kit/Pagination.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';
import { shortDateTime } from '@/lib/format';
import type { NotificationItem, Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Bell, CheckCheck } from 'lucide-vue-next';

defineProps<{ notifications: Paginated<NotificationItem>; filter: 'all' | 'unread' }>();

const tabs = [
    { key: 'all', label: 'All' },
    { key: 'unread', label: 'Unread' },
];
</script>

<template>
    <Head title="Notifications" />

    <AuthenticatedLayout>
        <PageHeader title="Notifications" subtitle="Every approval, rejection and new request that concerned you.">
            <button class="btn btn-secondary" @click="router.post('/notifications/read-all', {}, { preserveScroll: true })"><CheckCheck class="h-4 w-4" aria-hidden="true" /> Mark all read</button>
        </PageHeader>

        <div class="mb-4 flex gap-2">
            <Link
                v-for="t in tabs"
                :key="t.key"
                :href="`/notifications?filter=${t.key}`"
                :class="[
                    'rounded-full px-4 py-2 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light focus-visible:ring-offset-2',
                    filter === t.key ? 'bg-forest-light text-white' : 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-50',
                ]"
            >{{ t.label }}</Link>
        </div>

        <TableCard title="History" subtitle="Open a notification to see the request it belongs to">
            <ul v-if="notifications.data.length" class="divide-y divide-slate-100">
                <li v-for="n in notifications.data" :key="n.id">
                    <Link :href="`/notifications/${n.id}/open`" :class="['flex items-start gap-3 px-5 py-4 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-forest-light', n.read ? '' : 'bg-emerald-50/60']">
                        <span :class="['mt-2 h-2.5 w-2.5 shrink-0 rounded-full', n.read ? 'bg-slate-300' : 'bg-emerald-600']" :title="n.read ? 'Read' : 'Unread'" />
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold text-slate-900">{{ n.title }}</span>
                            <span class="block text-slate-700">{{ n.message }}</span>
                        </span>
                        <span class="shrink-0 text-sm text-slate-600">{{ shortDateTime(n.created_at) }}</span>
                    </Link>
                </li>
            </ul>
            <EmptyState v-else :title="filter === 'unread' ? 'No unread notifications' : 'No notifications yet'" text="New requests and decisions will appear here." :icon="Bell" />
            <template #footer>
                <Pagination :links="notifications.links" :from="notifications.from" :to="notifications.to" :total="notifications.total" />
            </template>
        </TableCard>
    </AuthenticatedLayout>
</template>
