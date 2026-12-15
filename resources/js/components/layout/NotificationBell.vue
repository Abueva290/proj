<script setup lang="ts">
import { shortDateTime } from '@/lib/format';
import type { SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Bell, CheckCheck, ClipboardCheck } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const page = usePage<SharedData>();
const data = computed(() => page.props.notifications);
const open = ref(false);
const root = ref<HTMLElement | null>(null);
let timer: ReturnType<typeof setInterval> | undefined;

const unread = computed(() => data.value?.unread ?? 0);
const pending = computed(() => data.value?.pending_approvals ?? 0);
const badge = computed(() => (unread.value > 99 ? '99+' : String(unread.value)));

function onDocumentClick(e: MouseEvent) {
    if (open.value && root.value && !root.value.contains(e.target as Node)) open.value = false;
}
function onKey(e: KeyboardEvent) {
    if (e.key === 'Escape') open.value = false;
}
function readAll() {
    router.post('/notifications/read-all', {}, { preserveScroll: true });
}

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onKey);
    timer = setInterval(() => {
        if (!document.hidden) router.reload({ only: ['notifications'] });
    }, 60000);
});
onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onKey);
    clearInterval(timer);
});
</script>

<template>
    <div v-if="data" ref="root" class="relative">
        <button
            type="button"
            class="relative grid h-10 w-10 place-items-center rounded-full border border-slate-200 bg-white text-slate-700 transition-colors hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light"
            :aria-label="`Notifications, ${unread} unread`"
            aria-haspopup="true"
            :aria-expanded="open"
            @click="open = !open"
        >
            <Bell class="h-5 w-5" aria-hidden="true" />
            <span v-if="unread" class="absolute -right-1 -top-1 grid min-w-5 place-items-center rounded-full bg-red-700 px-1 text-xs font-bold leading-5 text-white" data-testid="unread-badge">{{ badge }}</span>
        </button>

        <div v-if="open" class="z-40 overflow-hidden max-sm:fixed max-sm:inset-x-4 max-sm:top-32 sm:absolute sm:right-0 sm:mt-2 sm:w-[22rem] rounded-xl border border-slate-200 bg-white shadow-lg" role="dialog" aria-label="Notifications">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                <h2 class="text-base font-semibold text-slate-900">Notifications</h2>
                <button v-if="unread" type="button" class="inline-flex items-center gap-1 rounded text-sm font-semibold text-emerald-800 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light" @click="readAll">
                    <CheckCheck class="h-4 w-4" aria-hidden="true" /> Mark all read
                </button>
            </div>

            <Link v-if="data.pending_approvals !== null && pending > 0" href="/approval" class="flex items-center gap-3 border-b border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900 hover:bg-amber-100" @click="open = false">
                <ClipboardCheck class="h-5 w-5 shrink-0" aria-hidden="true" />
                {{ pending }} request{{ pending === 1 ? '' : 's' }} waiting for your decision
            </Link>

            <ul v-if="data.recent.length" class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                <li v-for="n in data.recent" :key="n.id">
                    <Link :href="`/notifications/${n.id}/open`" :class="['flex gap-3 px-4 py-3 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-forest-light', n.read ? '' : 'bg-emerald-50/60']" @click="open = false">
                        <span :class="['mt-2 h-2 w-2 shrink-0 rounded-full', n.read ? 'bg-transparent' : 'bg-emerald-600']" aria-hidden="true" />
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-slate-900">{{ n.title }}</span>
                            <span class="mt-0.5 block text-sm text-slate-700">{{ n.message }}</span>
                            <span class="mt-1 block text-xs text-slate-600">{{ shortDateTime(n.created_at) }}</span>
                        </span>
                    </Link>
                </li>
            </ul>
            <p v-else class="px-4 py-8 text-center text-sm text-slate-600">You have no notifications yet.</p>

            <Link href="/notifications" class="block border-t border-slate-200 px-4 py-3 text-center text-sm font-semibold text-emerald-800 hover:bg-slate-50" @click="open = false">View all notifications</Link>
        </div>
    </div>
</template>
