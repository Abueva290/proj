<script setup lang="ts">
import { movementLabel } from '@/lib/format';
import type { StockMovement } from '@/types';
import { ArrowDownToLine, ArrowUpFromLine, ClipboardCheck } from 'lucide-vue-next';

// A movement type is a category, not a status, so it is plain text with an icon instead of a badge.
defineProps<{ type: StockMovement['type'] }>();

const icons = { stock_in: ArrowDownToLine, stock_out: ArrowUpFromLine, request_approval: ClipboardCheck };
</script>

<template>
    <span class="flex items-center gap-2 whitespace-nowrap text-slate-800">
        <component :is="icons[type]" class="h-4 w-4 shrink-0 text-slate-500 print:hidden" aria-hidden="true" /> {{ movementLabel(type) }}
    </span>
</template>
