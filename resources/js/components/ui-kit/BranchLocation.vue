<script setup lang="ts">
defineProps<{ branch: string | null; location: string | null }>();
</script>

<template>
    <p class="font-medium text-slate-900">{{ branch ?? 'No branch' }}</p>
    <p class="text-xs text-slate-600">{{ location ?? 'No location set' }}</p>
</template>
