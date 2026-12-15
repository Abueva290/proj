<script setup lang="ts">
defineProps<{ id: string; label: string; error?: string }>();
</script>

<template>
    <div>
        <label :for="id" class="mb-1 block text-sm font-semibold text-slate-800">{{ label }}</label>
        <slot />
        <p v-if="error" class="mt-1 text-sm text-red-700" role="alert">{{ error }}</p>
    </div>
</template>
