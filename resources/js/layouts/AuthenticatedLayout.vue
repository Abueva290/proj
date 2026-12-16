<script setup lang="ts">
import BrandLogo from '@/components/layout/BrandLogo.vue';
import NotificationBell from '@/components/layout/NotificationBell.vue';
import ConfirmDialog from '@/components/ui-kit/ConfirmDialog.vue';
import type { Role, SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowDownToLine,
    ArrowUpFromLine,
    CheckCircle2,
    ClipboardList,
    FileBarChart,
    LayoutDashboard,
    LogOut,
    Menu,
    PackageSearch,
    PencilLine,
    Tags, Truck,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

defineProps<{ title?: string }>();

document.documentElement.classList.remove('dark');

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user);
const initials = computed(() => (user.value?.name ?? '?').split(/\s+/).map((w) => w[0]).slice(0, 2).join('').toUpperCase());
const flash = computed(() => page.props.flash?.success);
const requestError = computed(() => page.props.errors?.request);

interface NavEntry {
    label: string;
    href: string;
    icon: typeof LayoutDashboard;
    color: string;
    roles: Role[];
}

const ALL: Role[] = ['supervisor', 'staff', 'controller'];
const nav: NavEntry[] = [
    { label: 'Dashboard', href: '/dashboard', icon: LayoutDashboard, color: 'text-orange-300', roles: ALL },
    { label: 'Inventory Request', href: '/inventory-requests', icon: ClipboardList, color: 'text-red-400', roles: ['supervisor'] },
    { label: 'Encoding', href: '/encoding', icon: PencilLine, color: 'text-yellow-300', roles: ['staff'] },
    { label: 'Approval', href: '/approval', icon: CheckCircle2, color: 'text-emerald-400', roles: ['controller'] },
    { label: 'Inventory Records', href: '/inventory-records', icon: PackageSearch, color: 'text-amber-200', roles: ['controller'] },
    { label: 'Categories', href: '/categories', icon: Tags, color: 'text-amber-300', roles: ['controller'] },
    { label: 'Suppliers', href: '/suppliers', icon: Truck, color: 'text-lime-300', roles: ['controller'] },
    { label: 'Reports', href: '/reports', icon: FileBarChart, color: 'text-violet-300', roles: ['supervisor', 'controller'] },
    { label: 'Deliveries', href: '/deliveries', icon: Truck, color: 'text-lime-300', roles: ['staff'] },
    { label: 'Stock In', href: '/stock-in', icon: ArrowDownToLine, color: 'text-sky-300', roles: ['staff'] },
    { label: 'Stock Out', href: '/stock-out', icon: ArrowUpFromLine, color: 'text-pink-300', roles: ['staff'] },
];

const items = computed(() => nav.filter((n) => user.value && n.roles.includes(user.value.role)));
const isActive = (href: string) => page.url.split('?')[0].startsWith(href);

const loggingOut = ref(false);
const menuOpen = ref(false);
watch(() => page.url, () => (menuOpen.value = false));

const showFlash = ref(false);
let timer: ReturnType<typeof setTimeout> | undefined;
watch(
    flash,
    (msg) => {
        showFlash.value = !!msg;
        clearTimeout(timer);
        if (msg) timer = setTimeout(() => (showFlash.value = false), 5000);
    },
    { immediate: true },
);
</script>

<template>
    <div class="min-h-screen bg-white text-slate-900 lg:flex lg:p-3 lg:gap-3">
        <div class="flex items-center justify-between bg-forest px-4 py-3 text-white print:hidden lg:hidden">
            <div class="flex items-center gap-2 font-serif font-bold"><BrandLogo class="h-9 w-9" /> Lemongrass Buffet</div>
            <button aria-label="Toggle menu" @click="menuOpen = !menuOpen"><component :is="menuOpen ? X : Menu" class="h-6 w-6" /></button>
        </div>

        <aside
            :class="[
                'flex-col bg-forest text-white print:!hidden lg:sticky lg:top-3 lg:flex lg:h-[calc(100vh-1.5rem)] lg:w-60 lg:shrink-0 lg:rounded-2xl',
                menuOpen ? 'flex' : 'hidden',
            ]"
        >
            <div class="hidden flex-col items-center px-6 pb-5 pt-8 text-center lg:flex">
                <BrandLogo class="h-28 w-28 ring-4 ring-white/10" />
                <div class="mt-3 text-sm font-semibold uppercase tracking-wide text-emerald-100">Inventory System</div>
            </div>

            <nav class="flex-1 space-y-1 px-3 py-3" aria-label="Main">
                <Link
                    v-for="n in items"
                    :key="n.href"
                    :href="n.href"
                    :class="[
                        'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white',
                        isActive(n.href) ? 'bg-white/15' : 'hover:bg-white/10',
                    ]"
                    :aria-current="isActive(n.href) ? 'page' : undefined"
                >
                    <component :is="n.icon" :class="['h-5 w-5', n.color]" />
                    {{ n.label }}
                </Link>
            </nav>

            <div class="border-t border-white/15 p-3">
                <button type="button" @click="loggingOut = true" class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-semibold hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    <LogOut class="h-5 w-5 text-gray-300" /> Logout
                </button>
            </div>
        </aside>

        <main class="min-w-0 flex-1 p-4 lg:p-6">
            <div class="mb-4 flex items-center justify-end print:hidden gap-3 text-sm text-slate-700">
                <NotificationBell />
                <Link href="/account" class="flex items-center gap-2 rounded-full py-1 pl-1 pr-3 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light" title="My account and email address">
                    <span class="grid h-9 w-9 place-items-center rounded-full bg-forest-light text-xs font-bold text-white" aria-hidden="true">{{ initials }}</span>
                    <span class="leading-tight">
                        <span class="block font-semibold text-slate-900">{{ user?.name }}</span>
                        <span class="block text-xs">{{ user?.role_label }}</span>
                    </span>
                </Link>
            </div>

            <div v-if="user && !user.email" class="print:hidden mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">
                No email address is saved for your account, so you will not receive email notifications.
                <Link href="/account" class="font-semibold underline">Add your email</Link>
            </div>

            <div v-if="requestError" role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">{{ requestError }}</div>

            <div v-if="showFlash && flash" role="status" class="mb-4 flex items-start print:hidden justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                <span>{{ flash }}</span>
                <button aria-label="Dismiss" @click="showFlash = false"><X class="h-4 w-4" /></button>
            </div>

            <slot />
        </main>

        <ConfirmDialog v-model:open="loggingOut" title="Log out?" description="You will need to sign in again to continue." confirm-label="Yes, log out" @confirm="router.post('/logout')" />
    </div>
</template>
