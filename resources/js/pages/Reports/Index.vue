<script setup lang="ts">
import BranchSelect from '@/components/forms/BranchSelect.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import BranchLocation from '@/components/ui-kit/BranchLocation.vue';
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import MovementType from '@/components/ui-kit/MovementType.vue';
import StatCard from '@/components/ui-kit/StatCard.vue';
import StatusBadge from '@/components/ui-kit/StatusBadge.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';
import { movementLabel, num, peso, shortDateTime, statusLabel } from '@/lib/format';
import type { PdfColumn, ReportPdf } from '@/lib/reportPdf';
import type { RequestStatus, SharedData, StockMovement } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { AlertTriangle, ArrowDownToLine, ArrowRightLeft, ArrowUpFromLine, Boxes, CheckCircle2, ClipboardCheck, ClipboardList, Clock, Coins, Download, FileBarChart, LoaderCircle, PackageX, Printer, Truck, XCircle } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';

type ReportType = 'stock' | 'movement' | 'requests';

interface StockRow { id: number; name: string; category: string | null; branch: string | null; location: string | null; unit: string; qty_on_hand: number; reorder_level: number; unit_price: number; value: number; status: string }
interface MovementRow { id: number; at: string; item: string; branch: string | null; location: string | null; type: StockMovement['type']; quantity: number; unit: string; unit_price: number | null; amount: number | null; by: string; supplier: string | null; notes: string | null }
interface RequestRow { id: number; request_code: string; branch: string; at: string; requester: string | null; items_count: number; qty_requested: number; qty_approved: number | null; status: RequestStatus; reviewer: string | null }

const props = defineProps<{
    rows: (StockRow | MovementRow | RequestRow)[];
    kpis: { key: string | null; label: string; value: number; money?: boolean; count?: number }[];
    filters: { type: ReportType; from: string; to: string; branch: string | number; category: string | number; location: string; level: string; supplier: string | number; movement: string; status: string };
    categories: { id: number; name: string }[];
    locations: string[];
    suppliers: { id: number; name: string }[];
    business: string;
    generatedAt: string;
}>();

const page = usePage<SharedData>();
const type = computed(() => props.filters.type);
const stockRows = computed(() => props.rows as StockRow[]);
const movementRows = computed(() => props.rows as MovementRow[]);
const requestRows = computed(() => props.rows as RequestRow[]);

const tabs: { key: ReportType; label: string; title: string }[] = [
    { key: 'stock', label: 'Stock on Hand', title: 'Stock on Hand Report' },
    { key: 'movement', label: 'Stock Movement', title: 'Stock Movement Report' },
    { key: 'requests', label: 'Requests', title: 'Inventory Request Report' },
];
const current = computed(() => tabs.find((t) => t.key === type.value) ?? tabs[0]);

const filter = reactive({ ...props.filters, branch: (props.filters.branch ? Number(props.filters.branch) : '') as number | '', category: String(props.filters.category ?? ''), supplier: String(props.filters.supplier ?? '') });

function clean(f: Record<string, unknown>): Record<string, string> {
    const used: Record<ReportType, string[]> = { stock: ['branch', 'category', 'location', 'level'], movement: ['from', 'to', 'branch', 'movement', 'supplier'], requests: ['from', 'to', 'branch', 'status'] };
    return Object.fromEntries(['type', ...used[type.value]].filter((k) => f[k]).map((k) => [k, String(f[k])]));
}

const apply = () => router.get('/reports', clean(filter), { preserveState: true, preserveScroll: true, replace: true });

// Each KPI filters this report by its own key and keeps the dates, category and location already chosen.
const kpiFilter: Record<ReportType, 'level' | 'movement' | 'status'> = { stock: 'level', movement: 'movement', requests: 'status' };
const looks = {
    stock: [
        { icon: Boxes, tone: 'sky', hint: 'All items' },
        { icon: AlertTriangle, tone: 'orange', hint: 'At reorder level' },
        { icon: PackageX, tone: 'rose', hint: 'Nothing on hand' },
        { icon: Coins, tone: 'emerald', hint: 'On hand × price' },
    ],
    movement: [
        { icon: ArrowRightLeft, tone: 'sky', hint: 'In this period' },
        { icon: ArrowDownToLine, tone: 'emerald', hint: '' },
        { icon: ClipboardCheck, tone: 'amber', hint: '' },
        { icon: ArrowUpFromLine, tone: 'orange', hint: '' },
    ],
    requests: [
        { icon: ClipboardList, tone: 'sky', hint: 'In this period' },
        { icon: Clock, tone: 'amber', hint: 'Awaiting review' },
        { icon: Truck, tone: 'sky', hint: 'On the way' },
        { icon: CheckCircle2, tone: 'emerald', hint: 'Added to stock' },
        { icon: XCircle, tone: 'rose', hint: 'Not added to stock' },
    ],
} as const;
const cards = computed(() =>
    props.kpis.map((k, i) => {
        const look = looks[type.value][i];
        const field = kpiFilter[type.value];
        return {
            label: k.label,
            value: k.money ? peso(k.value) : k.value,
            icon: look.icon,
            tone: look.tone,
            hint: k.count === undefined ? look.hint : `${k.count} ${k.count === 1 ? 'entry' : 'entries'}`,
            href: `/reports?${new URLSearchParams(clean({ ...props.filters, [field]: k.key ?? '' }))}`,
            active: k.key === props.filters[field],
        };
    }),
);
const day = (d: string) => new Date(`${d}T00:00:00`).toLocaleDateString('en-PH', { year: 'numeric', month: 'long', day: 'numeric' });
const period = computed(() => (type.value === 'stock' ? `As of ${shortDateTime(props.generatedAt)}` : `${day(props.filters.from)} to ${day(props.filters.to)}`));
const print = () => window.print();

// Printed and exported copies say which branch they cover.
const heading = computed(() => {
    const name = page.props.branches.find((b) => String(b.id) === String(props.filters.branch))?.name;
    return `${props.business} - ${name ? `${name} Branch` : 'All Branches'}`;
});


// The filters already applied, in words, so a printed copy says what it covers.
const filterNotes = computed(() => {
    const f = props.filters;
    const notes: Record<ReportType, (string | false)[]> = {
        stock: [
            !!f.category && `Category: ${props.categories.find((c) => String(c.id) === String(f.category))?.name ?? 'Unknown'}`,
            !!f.location && `Location: ${f.location}`,
            !!f.level && `Status: ${{ in: 'In Stock', low: 'Low Stock', out: 'Out of Stock' }[f.level]}`,
        ],
        movement: [
            !!f.movement && `Type: ${movementLabel(f.movement as StockMovement['type'])}`,
            !!f.supplier && `Supplier: ${props.suppliers.find((s) => String(s.id) === String(f.supplier))?.name ?? 'Unknown'}`,
        ],
        requests: [!!f.status && `Status: ${statusLabel(f.status)}`],
    };
    return notes[type.value].filter((n): n is string => !!n);
});

const sum = (values: (number | null)[]) => peso(values.reduce<number>((t, v) => t + (v ?? 0), 0));

/** Columns, rows and total for the PDF. They come from the rows on screen, so both always match. */
function pdfTable(): { columns: PdfColumn[]; rows: string[][]; total?: ReportPdf['total'] } {
    const right = (header: string, min?: number): PdfColumn => ({ header, align: 'right', min });
    if (type.value === 'stock') {
        return {
            columns: [{ header: 'Item' }, { header: 'Category' }, { header: 'Branch' }, { header: 'Location' }, { header: 'Status', status: true }, right('On hand'), right('Reorder at'), right('Unit price'), right('Stock value')],
            rows: stockRows.value.map((r) => [r.name, r.category ?? '—', r.branch ?? 'No branch', r.location ?? 'Not set', r.status, `${num(r.qty_on_hand)} ${r.unit}`, `${num(r.reorder_level)} ${r.unit}`, peso(r.unit_price), peso(r.value)]),
            total: { label: 'Total stock value', value: sum(stockRows.value.map((r) => r.value)) },
        };
    }
    if (type.value === 'movement') {
        return {
            columns: [{ header: 'Date', min: 33 }, { header: 'Item', min: 33 }, { header: 'Branch / location', min: 39 }, { header: 'Type', min: 31 }, { header: 'Recorded by', min: 25 }, { header: 'Supplier / notes' }, right('Quantity', 21), right('Unit price', 22), right('Amount', 25)],
            rows: movementRows.value.map((r) => [shortDateTime(r.at), r.item, [r.branch, r.location].filter(Boolean).join('\n') || 'Not set', movementLabel(r.type), r.by, [r.supplier, r.notes].filter(Boolean).join(' · ') || '—', `${r.type === 'stock_out' ? '−' : '+'}${num(r.quantity)} ${r.unit}`, peso(r.unit_price), peso(r.amount)]),
            // Adding stock in and stock out together means nothing, so a total only appears for one type.
            total: props.filters.movement ? { label: `Total ${movementLabel(props.filters.movement as StockMovement['type'])}`, value: sum(movementRows.value.map((r) => r.amount)) } : undefined,
        };
    }
    return {
        columns: [{ header: 'Request' }, { header: 'Branch' }, { header: 'Date' }, { header: 'Requested by' }, { header: 'Status', status: true }, { header: 'Reviewed by' }, right('Items'), right('Qty requested'), right('Qty approved')],
        rows: requestRows.value.map((r) => [r.request_code, r.branch, shortDateTime(r.at), r.requester ?? '—', statusLabel(r.status), r.reviewer ?? '—', String(r.items_count), num(r.qty_requested), r.qty_approved === null ? '—' : num(r.qty_approved)]),
    };
}

const exporting = ref(false);
const exportFailed = ref(false);

async function exportPdf() {
    exporting.value = true;
    exportFailed.value = false;
    try {
        // Loaded only when needed, so the Reports page itself stays light.
        const { downloadReportPdf } = await import('@/lib/reportPdf');
        const user = page.props.auth.user;
        const today = new Date(props.generatedAt).toLocaleDateString('en-CA', { timeZone: 'Asia/Manila' });
        await downloadReportPdf({
            title: current.value.title,
            branch: heading.value,
            details: [period.value, ...filterNotes.value],
            preparedBy: `${user?.name} (${user?.role_label})`,
            generatedAt: new Date(props.generatedAt).toLocaleString('en-PH', { dateStyle: 'medium', timeStyle: 'short' }),
            kpis: props.kpis.map((k) => ({ label: k.label, value: k.money ? peso(k.value) : num(k.value) })),
            ...pdfTable(),
            fileName: `lemongrass-${type.value}-report-${today}.pdf`,
        });
    } catch (e) {
        console.error(e);
        exportFailed.value = true;
    } finally {
        exporting.value = false;
    }
}

const errors = computed(() => page.props.errors);
</script>

<template>
    <Head title="Reports" />

    <AuthenticatedLayout>
        <PageHeader class="print:hidden" title="Reports" subtitle="View, print or download inventory reports.">
            <button type="button" class="btn btn-secondary" :disabled="exporting || !rows.length" @click="exportPdf">
                <LoaderCircle v-if="exporting" class="h-4 w-4 animate-spin" aria-hidden="true" /><Download v-else class="h-4 w-4" aria-hidden="true" /> Export PDF
            </button>
            <button type="button" class="btn btn-primary" @click="print"><Printer class="h-4 w-4" aria-hidden="true" /> Print</button>
        </PageHeader>

        <p v-if="exportFailed" role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900 print:hidden">The PDF could not be created. Refresh the page and try again.</p>

        <header class="mb-4 hidden items-center gap-4 print:flex">
            <img src="/images/lemongrass-logo.jpg" alt="" class="h-16 w-16 rounded-full" />
            <div>
                <p class="text-xl font-bold">{{ current.title }}</p>
                <p class="text-sm">{{ heading }}</p>
                <p class="text-sm">{{ period }} · Prepared by {{ page.props.auth.user?.name }} ({{ page.props.auth.user?.role_label }})</p>
            </div>
        </header>

        <nav class="mb-4 flex flex-wrap gap-2 print:hidden" aria-label="Report type">
            <Link
                v-for="t in tabs"
                :key="t.key"
                :href="`/reports?type=${t.key}`"
                :aria-current="type === t.key ? 'page' : undefined"
                :class="[
                    'rounded-full px-4 py-2 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest-light focus-visible:ring-offset-2',
                    type === t.key ? 'bg-forest-light text-white' : 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-50',
                ]"
            >{{ t.label }}</Link>
        </nav>

        <div :class="['mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 print:mb-4 print:gap-2', cards.length > 4 ? 'lg:grid-cols-5 print:grid-cols-5' : 'lg:grid-cols-4 print:grid-cols-4']">
            <StatCard v-for="c in cards" :key="c.label" v-bind="c" class="print:!p-3" />
        </div>

        <TableCard :title="current.title" :subtitle="period">
            <template #toolbar>
                <form class="flex flex-wrap items-end gap-3 print:hidden" @submit.prevent="apply">
                    <div>
                        <label for="r-branch" class="mb-1 block text-sm font-semibold text-slate-800">Branch</label>
                        <BranchSelect id="r-branch" v-model="filter.branch" all="All branches" class="field-sm w-40" />
                    </div>
                    <template v-if="type === 'stock'">
                        <div>
                            <label for="r-category" class="mb-1 block text-sm font-semibold text-slate-800">Category</label>
                            <select id="r-category" v-model="filter.category" class="field-sm w-48">
                                <option value="">All categories</option>
                                <option v-for="c in categories" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="r-location" class="mb-1 block text-sm font-semibold text-slate-800">Location</label>
                            <select id="r-location" v-model="filter.location" class="field-sm w-56">
                                <option value="">All locations</option>
                                <option v-for="l in locations" :key="l">{{ l }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="r-level" class="mb-1 block text-sm font-semibold text-slate-800">Status</label>
                            <select id="r-level" v-model="filter.level" class="field-sm w-44">
                                <option value="">Any status</option>
                                <option value="in">In stock</option>
                                <option value="low">Low stock</option>
                                <option value="out">Out of stock</option>
                            </select>
                        </div>
                    </template>
                    <template v-else>
                        <div>
                            <label for="r-from" class="mb-1 block text-sm font-semibold text-slate-800">From</label>
                            <input id="r-from" v-model="filter.from" type="date" required class="field-sm" />
                        </div>
                        <div>
                            <label for="r-to" class="mb-1 block text-sm font-semibold text-slate-800">To</label>
                            <input id="r-to" v-model="filter.to" type="date" required :min="filter.from" class="field-sm" />
                        </div>
                        <div v-if="type === 'movement'">
                            <label for="r-supplier" class="mb-1 block text-sm font-semibold text-slate-800">Supplier</label>
                            <select id="r-supplier" v-model="filter.supplier" class="field-sm w-56">
                                <option value="">All suppliers</option>
                                <option v-for="s in suppliers" :key="s.id" :value="String(s.id)">{{ s.name }}</option>
                            </select>
                        </div>
                        <div v-if="type === 'movement'">
                            <label for="r-movement" class="mb-1 block text-sm font-semibold text-slate-800">Type</label>
                            <select id="r-movement" v-model="filter.movement" class="field-sm w-44">
                                <option value="">All types</option>
                                <option value="stock_in">Stock In</option>
                                <option value="stock_out">Stock Out</option>
                                <option value="request_approval">Request Delivery</option>
                            </select>
                        </div>
                        <div v-else>
                            <label for="r-status" class="mb-1 block text-sm font-semibold text-slate-800">Status</label>
                            <select id="r-status" v-model="filter.status" class="field-sm w-48">
                                <option value="">All statuses</option>
                                <option value="pending">Pending</option>
                                <option value="approved">For Delivery</option>
                                <option value="received">Received</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>
                    </template>
                    <button type="submit" class="btn btn-primary">Generate</button>
                    <p v-if="errors.to || errors.from" class="w-full text-sm text-red-700" role="alert">{{ errors.to ?? errors.from }}</p>
                </form>
            </template>

            <EmptyState v-if="!rows.length" title="Nothing to report" text="No records match these filters. Try a wider date range." :icon="FileBarChart" />

            <table v-else-if="type === 'stock'" class="data-table">
                <caption class="sr-only">{{ current.title }}</caption>
                <thead>
                    <tr>
                        <th scope="col">Item</th><th scope="col">Category</th><th scope="col">Branch / location</th>
                        <th scope="col" class="num">On hand</th><th scope="col" class="num">Unit price</th><th scope="col" class="num">Stock value</th><th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="r in stockRows" :key="r.id">
                        <td class="font-semibold text-slate-900">{{ r.name }}</td>
                        <td class="text-slate-700">{{ r.category }}</td>
                        <td><BranchLocation :branch="r.branch" :location="r.location" /></td>
                        <td class="num text-slate-900">{{ num(r.qty_on_hand) }} {{ r.unit }}</td>
                        <td class="num text-slate-700">{{ peso(r.unit_price) }}</td>
                        <td class="num font-semibold text-slate-900">{{ peso(r.value) }}</td>
                        <td><StatusBadge :status="r.status" /></td>
                    </tr>
                </tbody>
            </table>

            <table v-else-if="type === 'movement'" class="data-table">
                <caption class="sr-only">{{ current.title }}</caption>
                <thead>
                    <tr>
                        <th scope="col">Date</th><th scope="col">Item</th><th scope="col">Type</th><th scope="col">Supplier</th>
                        <th scope="col" class="num">Quantity</th><th scope="col" class="num">Unit price</th><th scope="col" class="num">Amount</th><th scope="col">Recorded by</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="r in movementRows" :key="r.id">
                        <td class="whitespace-nowrap text-slate-700">{{ shortDateTime(r.at) }}</td>
                        <td><p class="font-semibold text-slate-900">{{ r.item }}</p><p class="text-xs text-slate-600">{{ [r.branch, r.location].filter(Boolean).join(' · ') || 'Not set' }}</p></td>
                        <td><MovementType :type="r.type" /></td>
                        <td class="text-slate-700">{{ r.supplier ?? '—' }}</td>
                        <td class="num text-slate-900">{{ r.type === 'stock_out' ? '−' : '+' }}{{ num(r.quantity) }} {{ r.unit }}</td>
                        <td class="num text-slate-700">{{ peso(r.unit_price) }}</td>
                        <td class="num font-semibold text-slate-900">{{ peso(r.amount) }}</td>
                        <td class="text-slate-700">{{ r.by }}</td>
                    </tr>
                </tbody>
            </table>

            <table v-else class="data-table">
                <caption class="sr-only">{{ current.title }}</caption>
                <thead>
                    <tr>
                        <th scope="col">Request</th><th scope="col">Date</th><th scope="col">Requested by</th>
                        <th scope="col" class="num">Items</th><th scope="col" class="num">Qty requested</th><th scope="col" class="num">Qty approved</th><th scope="col">Status</th><th scope="col">Reviewed by</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="r in requestRows" :key="r.id">
                        <td class="whitespace-nowrap"><Link :href="`/requests/${r.id}`" class="font-semibold text-slate-900 underline-offset-2 hover:underline">{{ r.request_code }}</Link><p class="text-xs text-slate-600">{{ r.branch }}</p></td>
                        <td class="whitespace-nowrap text-slate-700">{{ shortDateTime(r.at) }}</td>
                        <td class="text-slate-700">{{ r.requester }}</td>
                        <td class="num text-slate-700">{{ r.items_count }}</td>
                        <td class="num text-slate-700">{{ num(r.qty_requested) }}</td>
                        <td class="num font-semibold text-slate-900">{{ r.qty_approved === null ? '—' : num(r.qty_approved) }}</td>
                        <td><StatusBadge :status="r.status" /></td>
                        <td class="text-slate-700">{{ r.reviewer ?? '—' }}</td>
                    </tr>
                </tbody>
            </table>
        </TableCard>
    </AuthenticatedLayout>
</template>
