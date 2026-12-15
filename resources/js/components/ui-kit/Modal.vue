<script setup lang="ts">
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';

defineProps<{ open: boolean; title: string; description?: string; wide?: boolean }>();
defineEmits<{ 'update:open': [value: boolean] }>();
</script>

<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogContent :class="['max-h-[90vh] overflow-y-auto bg-white text-slate-900', wide ? 'sm:max-w-2xl' : 'sm:max-w-lg']">
            <DialogHeader>
                <DialogTitle class="font-serif text-xl text-forest">{{ title }}</DialogTitle>
                <DialogDescription v-if="description">{{ description }}</DialogDescription>
                <DialogDescription v-else class="sr-only">{{ title }}</DialogDescription>
            </DialogHeader>
            <slot />
        </DialogContent>
    </Dialog>
</template>
