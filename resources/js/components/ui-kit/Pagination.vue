<script setup lang="ts">
import type { PageLink } from '@/types';
import { Link } from '@inertiajs/vue3';

defineProps<{ links: PageLink[]; from: number | null; to: number | null; total: number }>();
</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-3 text-sm text-slate-700">
        <span>Showing {{ from ?? 0 }}–{{ to ?? 0 }} of {{ total }}</span>
        <nav v-if="links.length > 3" class="flex flex-wrap gap-1" aria-label="Pagination">
            <template v-for="(link, i) in links" :key="i">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    :class="[
                        'rounded-lg px-3 py-1.5 font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light',
                        link.active ? 'bg-forest-light text-white' : 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-50',
                    ]"
                    v-html="link.label"
                />
                <span v-else class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-slate-500" v-html="link.label" />
            </template>
        </nav>
    </div>
</template>
