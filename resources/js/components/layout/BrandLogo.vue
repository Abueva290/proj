<script setup lang="ts">
defineProps<{ class?: string }>();
</script>

<template>
    <img src="/images/lemongrass-logo.jpg" alt="Lemongrass Buffet logo" width="512" height="512" decoding="async" :class="['aspect-square select-none rounded-full object-cover', $props.class]" />
</template>
