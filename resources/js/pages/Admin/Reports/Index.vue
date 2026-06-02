<script setup lang="ts">
import { computed, ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { formatKhr, formatUsd } from '@/lib/format';

interface TopSellingItem {
    product_id: number;
    total_quantity: number;
    product: {
        id: number;
        name: string;
    };
}

interface RecentOrder {
    id: number;
    created_at: string;
    payment_method: 'cash' | 'khqr';
    total_usd: string;
    total_khr: number;
    status: string;
}

interface Metrics {
    cash_usd: number;
    cash_khr: number;
    khqr_usd: number;
    khqr_khr: number;
    total_orders: number;
    total_usd: number;
    total_khr: number;
}

interface PaginatedOrders {
    data: RecentOrder[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

const props = defineProps<{
    metrics: Metrics;
    topSelling: TopSellingItem[];
    recentOrders: PaginatedOrders;
    filters: {
        start_date: string;
        end_date: string;
        month: string;
        per_page: number;
    };
    filteredTotals: {
        total_orders: number;
        total_usd: number;
        total_khr: number;
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Daily Sales Report',
        href: '/admin/reports',
    },
];

const startDate = ref(props.filters.start_date || '');
const endDate = ref(props.filters.end_date || '');
const selectedMonth = ref(props.filters.month || '');

const monthOptions = computed(() => {
    const options: string[] = [];
    const now = new Date();
    for (let i = 0; i < 12; i += 1) {
        const date = new Date(now.getFullYear(), now.getMonth() - i, 1);
        options.push(`${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`);
    }
    return options;
});

const orders = computed(() => props.recentOrders.data);

const applyFilters = (page = 1) => {
    const payload: Record<string, string | number> = {
        per_page: props.recentOrders.per_page,
        page,
    };

    if (selectedMonth.value) {
        payload.month = selectedMonth.value;
    } else {
        if (startDate.value) payload.start_date = startDate.value;
        if (endDate.value) payload.end_date = endDate.value;
    }

    router.get(route('admin.reports.index'), payload, { preserveState: true, replace: true });
};

const formatTime = (iso: string) => {
    const date = new Date(iso);
    return date.toLocaleString('en-US', {
        year: 'numeric',
        month: 'short',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const paymentLabel = (method: 'cash' | 'khqr') => (method === 'cash' ? 'Cash' : 'KHQR');
const barWidth = (quantity: number, max: number) => (max > 0 ? `${(quantity / max) * 100}%` : '0%');

const resetFilters = () => {
    startDate.value = '';
    endDate.value = '';
    selectedMonth.value = '';
    applyFilters(1);
};

const escapeCsv = (value: string | number) => `"${String(value).replace(/"/g, '""')}"`;

const exportCsv = () => {
    const headers = ['Order ID', 'Date Time', 'Payment Method', 'USD Total', 'KHR Total', 'Status'];
    const rows = orders.value.map((order) => [
        order.id,
        formatTime(order.created_at),
        paymentLabel(order.payment_method),
        Number(order.total_usd).toFixed(2),
        Number(order.total_khr),
        order.status,
    ]);

    const csv = [headers, ...rows].map((row) => row.map(escapeCsv).join(',')).join('\n');

    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    const stamp = new Date().toISOString().slice(0, 10);

    link.href = url;
    link.download = `transactions-${stamp}.csv`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
};

const exportPdf = () => {
    window.print();
};
</script>

<template>
    <Head title="Daily Sales Report" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="report-print min-h-full bg-gradient-to-br from-slate-50 via-white to-amber-50 p-4 md:p-6">
            <div class="mx-auto max-w-7xl space-y-6">
                <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Admin</p>
                    <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Transaction Reports</h1>
                    <p class="mt-1 text-sm text-slate-600">Filter by month or date range and export clean records for filing.</p>
                </header>

                <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4 print:hidden">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-[0.15em] text-emerald-700">Cash USD Drawer</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ formatUsd(metrics.cash_usd) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-[0.15em] text-amber-700">Cash KHR Drawer</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ formatKhr(metrics.cash_khr) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-[0.15em] text-sky-700">KHQR USD Volume</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ formatUsd(metrics.khqr_usd) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-[0.15em] text-slate-700">Total Orders Today</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ metrics.total_orders }}</p>
                    </div>
                </section>

                <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm print:border-0 print:shadow-none">
                    <div class="grid gap-3 lg:grid-cols-6 print:hidden">
                        <label class="lg:col-span-1">
                            <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Start Date</span>
                            <input v-model="startDate" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </label>
                        <label class="lg:col-span-1">
                            <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">End Date</span>
                            <input v-model="endDate" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </label>
                        <label class="lg:col-span-2">
                            <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Month Selector</span>
                            <select v-model="selectedMonth" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">All Months</option>
                                <option v-for="month in monthOptions" :key="month" :value="month">{{ month }}</option>
                            </select>
                        </label>
                        <div class="flex flex-wrap items-end gap-2 lg:col-span-2">
                            <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700" @click="resetFilters">
                                Reset Filters
                            </button>
                            <button type="button" class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white" @click="applyFilters(1)">Apply Filters</button>
                            <button type="button" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white" @click="exportCsv">Export Excel (CSV)</button>
                            <button type="button" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white" @click="exportPdf">Export PDF</button>
                        </div>
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-3 print:mt-0">
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="text-xs uppercase tracking-wide text-slate-500">Filtered Orders</p>
                            <p class="text-xl font-bold text-slate-900">{{ filteredTotals.total_orders }}</p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="text-xs uppercase tracking-wide text-slate-500">Filtered USD</p>
                            <p class="text-xl font-bold text-slate-900">{{ formatUsd(filteredTotals.total_usd) }}</p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="text-xs uppercase tracking-wide text-slate-500">Filtered KHR</p>
                            <p class="text-xl font-bold text-slate-900">{{ formatKhr(filteredTotals.total_khr) }}</p>
                        </div>
                    </div>

                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">
                                    <th class="px-4 py-3">Order #</th>
                                    <th class="px-4 py-3">Date & Time</th>
                                    <th class="px-4 py-3">Method</th>
                                    <th class="px-4 py-3 text-right">USD</th>
                                    <th class="px-4 py-3 text-right">KHR</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="order in orders" :key="order.id" class="border-b border-slate-100 text-slate-900">
                                    <td class="px-4 py-3 font-medium">#{{ order.id }}</td>
                                    <td class="px-4 py-3">{{ formatTime(order.created_at) }}</td>
                                    <td class="px-4 py-3">
                                        <span
                                            class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                            :class="order.payment_method === 'khqr' ? 'bg-sky-100 text-sky-800' : 'bg-emerald-100 text-emerald-800'"
                                        >
                                            {{ paymentLabel(order.payment_method) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ formatUsd(Number(order.total_usd)) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ formatKhr(order.total_khr) }}</td>
                                </tr>
                                <tr v-if="!orders.length">
                                    <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">No transactions match the selected filters.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-4 print:hidden">
                        <p class="text-xs text-slate-500">Showing page {{ recentOrders.current_page }} of {{ recentOrders.last_page }} ({{ recentOrders.total }} records)</p>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 disabled:cursor-not-allowed disabled:opacity-50"
                                :disabled="recentOrders.current_page <= 1"
                                @click="applyFilters(recentOrders.current_page - 1)"
                            >
                                Previous
                            </button>
                            <button
                                type="button"
                                class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 disabled:cursor-not-allowed disabled:opacity-50"
                                :disabled="recentOrders.current_page >= recentOrders.last_page"
                                @click="applyFilters(recentOrders.current_page + 1)"
                            >
                                Next
                            </button>
                        </div>
                    </div>
                </section>

                <section class="rounded-xl border border-slate-200 bg-white shadow-sm print:hidden">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">Top Selling Drinks (Today)</h2>
                    </div>
                    <div class="space-y-4 px-5 py-4">
                        <div v-for="(item, index) in topSelling" :key="item.product_id" class="space-y-1">
                            <div class="flex items-center justify-between text-sm">
                                <span class="font-medium text-slate-900">
                                    <span class="mr-2 text-xs font-bold text-slate-400">{{ index + 1 }}.</span>
                                    {{ item.product.name }}
                                </span>
                                <span class="text-xs font-semibold text-slate-600">{{ item.total_quantity }} sold</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-emerald-500 transition-all" :style="{ width: barWidth(item.total_quantity, topSelling[0]?.total_quantity ?? 0) }"></div>
                            </div>
                        </div>
                        <p v-if="!topSelling.length" class="py-6 text-center text-sm text-slate-500">No sales data for today.</p>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>

<style>
@media print {
    [data-sidebar='sidebar'],
    header[class*='group-has-[[data-collapsible=icon]]/sidebar-wrapper'] {
        display: none !important;
    }

    .report-print {
        background: #fff !important;
        padding: 0 !important;
    }

    main {
        margin: 0 !important;
        box-shadow: none !important;
    }
}
</style>
