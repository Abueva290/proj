<script setup lang="ts">
import { shortDateTime } from '@/lib/format';
import type { TimelineEntry } from '@/types';
import { CheckCircle2, PackageCheck, Send, XCircle } from 'lucide-vue-next';

defineProps<{ entries: TimelineEntry[] }>();

function describe(e: TimelineEntry) {
    if (e.to === 'pending') return { label: 'Submitted for approval', icon: Send, tone: 'bg-sky-100 text-sky-800' };
    if (e.to === 'approved') return { label: e.from === 'rejected' ? 'Approved for delivery (rejection reversed)' : 'Approved for delivery', icon: CheckCircle2, tone: 'bg-sky-100 text-sky-800' };
    if (e.to === 'received') return { label: 'Received, stock added', icon: PackageCheck, tone: 'bg-emerald-100 text-emerald-800' };
    return { label: 'Rejected', icon: XCircle, tone: 'bg-red-100 text-red-800' };
}
</script>

<template>
    <ol class="relative space-y-5" aria-label="Request timeline">
        <li v-for="e in entries" :key="e.id" class="flex gap-3">
            <span :class="['grid h-9 w-9 shrink-0 place-items-center rounded-full', describe(e).tone]">
                <component :is="describe(e).icon" class="h-5 w-5" aria-hidden="true" />
            </span>
            <div class="min-w-0">
                <p class="font-semibold text-slate-900">{{ describe(e).label }}</p>
                <p class="text-sm text-slate-700">{{ e.by ?? 'System' }} · {{ shortDateTime(e.at) }}</p>
                <p v-if="e.remarks" class="mt-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800">{{ e.remarks }}</p>
            </div>
        </li>
    </ol>
</template>
