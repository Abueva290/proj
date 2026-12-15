<script setup lang="ts">
import DecisionForm from '@/components/requests/DecisionForm.vue';
import RequestDetailModal from '@/components/requests/RequestDetailModal.vue';
import type { InventoryRequestRow } from '@/types';

defineProps<{ request: InventoryRequestRow | null; intent?: 'approve' | 'reject' | null }>();
const emit = defineEmits<{ close: [] }>();
</script>

<template>
    <RequestDetailModal :request="request" :hide-items="request?.status !== 'approved'" @close="emit('close')">
        <template #actions="{ request: r }">
            <div v-if="r.status !== 'approved'" class="border-t border-slate-200 pt-4">
                <DecisionForm :key="r.id" :request="r" :intent="intent" @done="emit('close')" />
            </div>
        </template>
    </RequestDetailModal>
</template>
