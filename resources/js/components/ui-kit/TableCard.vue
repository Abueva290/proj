<script setup lang="ts">
defineProps<{ title: string; subtitle?: string }>();
</script>

<template>
    <section class="card flex flex-col overflow-hidden">
        <header class="flex flex-wrap print:hidden items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ title }}</h2>
                <p v-if="subtitle" class="text-sm text-slate-600">{{ subtitle }}</p>
            </div>
            <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2"><slot name="actions" /></div>
        </header>
        <div v-if="$slots.toolbar" class="print:hidden border-b border-slate-200 bg-slate-50 px-5 py-3"><slot name="toolbar" /></div>
        <div class="overflow-x-auto"><slot /></div>
        <footer v-if="$slots.footer" class="mt-auto border-t border-slate-200 px-5 py-3 text-sm"><slot name="footer" /></footer>
    </section>
</template>
