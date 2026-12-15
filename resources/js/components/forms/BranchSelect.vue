<script setup lang="ts">
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps<{ id: string; /** Text of the empty choice. Without it a branch must be picked. */ all?: string }>();
const model = defineModel<number | string>({ required: true });
const branches = computed(() => usePage<SharedData>().props.branches);
</script>

<template>
    <select :id="id" v-model="model" :required="!all">
        <option value="" :disabled="!all">{{ all ?? 'Select branch…' }}</option>
        <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
    </select>
</template>
