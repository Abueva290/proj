<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowDownToLine, ArrowUpFromLine, PencilLine } from 'lucide-vue-next';

defineProps<{ nextCode: string }>();
defineEmits<{ (e: 'new-entry'): void }>();
</script>

<template>
    <section aria-labelledby="quick-actions">
        <h2 id="quick-actions" class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-600">Quick actions</h2>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <button type="button" class="flex items-center gap-4 rounded-xl bg-forest-light p-4 text-left text-white shadow-card transition hover:bg-forest focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light focus-visible:ring-offset-2" @click="$emit('new-entry')">
                <span class="grid h-11 w-11 place-items-center rounded-lg bg-white/15"><PencilLine class="h-5 w-5" aria-hidden="true" /></span>
                <span><span class="block font-semibold">New Entry</span><span class="block text-xs text-emerald-50">Encode a request · {{ nextCode }}</span></span>
            </button>
            <Link href="/stock-in" class="card flex items-center gap-4 p-4 transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light">
                <span class="grid h-11 w-11 place-items-center rounded-lg bg-emerald-100 text-emerald-800"><ArrowDownToLine class="h-5 w-5" aria-hidden="true" /></span>
                <span><span class="block font-semibold text-slate-900">Stock In</span><span class="block text-xs text-slate-600">Bought without a request</span></span>
            </Link>
            <Link href="/stock-out" class="card flex items-center gap-4 p-4 transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light">
                <span class="grid h-11 w-11 place-items-center rounded-lg bg-orange-100 text-orange-800"><ArrowUpFromLine class="h-5 w-5" aria-hidden="true" /></span>
                <span><span class="block font-semibold text-slate-900">Stock Out</span><span class="block text-xs text-slate-600">Record kitchen usage</span></span>
            </Link>
        </div>
    </section>
</template>
