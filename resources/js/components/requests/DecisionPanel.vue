<script setup lang="ts">
import DecisionForm from '@/components/requests/DecisionForm.vue';
import type { InventoryRequestRow } from '@/types';

defineProps<{ request: InventoryRequestRow; blockedReason?: string | null }>();
</script>

<template>
    <section class="card p-5" aria-labelledby="decision-title">
        <h2 id="decision-title" class="text-lg font-semibold text-slate-900">{{ request.status === 'pending' ? 'Your decision' : 'Reconsider this request' }}</h2>
        <p v-if="blockedReason" class="mt-2 text-sm text-slate-700">{{ blockedReason }}</p>
        <template v-else>
            <p v-if="request.status === 'rejected'" class="mt-1 text-sm text-slate-700">This request was rejected. You can still approve it; the requester will get a new email.</p>
            <DecisionForm :key="`${request.id}-${request.status}`" class="mt-4" :request="request" />
        </template>
    </section>
</template>
