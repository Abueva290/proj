<script setup lang="ts">
import Modal from '@/components/ui-kit/Modal.vue';
import { LoaderCircle } from 'lucide-vue-next';

withDefaults(defineProps<{ open: boolean; title: string; description?: string; confirmLabel: string; tone?: 'primary' | 'success' | 'danger'; busy?: boolean }>(), {
    tone: 'primary',
});
const emit = defineEmits<{ 'update:open': [value: boolean]; confirm: [] }>();

const buttons = { primary: 'btn-primary', success: 'btn-success', danger: 'btn-danger-solid' };
</script>

<template>
    <Modal :open="open" :title="title" :description="description" @update:open="emit('update:open', $event)">
        <slot />
        <div class="flex justify-end gap-2">
            <button type="button" class="btn btn-secondary" :disabled="busy" @click="emit('update:open', false)">Cancel</button>
            <button type="button" :class="['btn', buttons[tone]]" :disabled="busy" @click="emit('confirm')">
                <LoaderCircle v-if="busy" class="h-4 w-4 animate-spin" aria-hidden="true" /> {{ confirmLabel }}
            </button>
        </div>
    </Modal>
</template>
