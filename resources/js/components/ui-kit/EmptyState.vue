<script setup lang="ts">
import { Inbox } from 'lucide-vue-next';
import type { Component } from 'vue';

withDefaults(defineProps<{ title: string; text?: string; icon?: Component }>(), { icon: Inbox });
</script>

<template>
    <div class="flex flex-col items-center px-6 py-12 text-center">
        <span class="grid h-14 w-14 place-items-center rounded-full bg-slate-100 text-slate-500 ring-8 ring-slate-50">
            <component :is="icon" class="h-6 w-6" aria-hidden="true" />
        </span>
        <p class="mt-4 text-sm font-semibold text-slate-800">{{ title }}</p>
        <p v-if="text" class="mt-1 max-w-xs text-sm text-slate-600">{{ text }}</p>
        <div v-if="$slots.default" class="mt-4"><slot /></div>
    </div>
</template>
