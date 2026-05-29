<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';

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

defineProps<{
    metrics: Metrics;
    topSelling: TopSellingItem[];
    recentOrders: RecentOrder[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Daily Sales Report',
        href: '/admin/reports',
    },
];

const formatUsd = (value: number) => `$${value.toFixed(2)}`;
const formatKhr = (value: number) => `${new Intl.NumberFormat('en-US').format(value)} KHR`;
const formatTime = (iso: string) => {
    const date = new Date(iso);
    return date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
};
const paymentLabel = (method: 'cash' | 'khqr') => (method === 'cash' ? 'Cash' : 'KHQR');
const barWidth = (quantity: number, max: number) => (max > 0 ? `${(quantity / max) * 100}%` : '0%');
</script>

<template>
    <Head title="Daily Sales Report" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="min-h-full bg-gradient-to-br from-slate-50 via-white to-amber-50 p-4 md:p-6">
            <div class="mx-auto max-w-7xl space-y-6">
                <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Admin</p>
                    <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Daily Sales Dashboard</h1>
                    <p class="mt-1 text-sm text-slate-600">Today's completed orders summary and performance metrics.</p>
                </header>

                <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-[0.15em] text-emerald-700">Cash USD Drawer</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ formatUsd(metrics.cash_usd) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-[0.15em] text-amber-700">Cash KHR Drawer</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ formatKhr(metrics.cash_khr) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-[0.15em] text-sky-700">KHQR Volume</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ formatKhr(metrics.khqr_khr) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-[0.15em] text-slate-700">Total Orders Today</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ metrics.total_orders }}</p>
                    </div>
                </section>

                <div class="grid gap-6 lg:grid-cols-5">
                    <div class="rounded-xl border border-slate-200 bg-white shadow-sm lg:col-span-3">
                        <div class="border-b border-slate-100 px-5 py-4">
                            <h2 class="text-sm font-semibold text-slate-900">Today's Transactions</h2>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead>
                                    <tr class="border-b border-slate-100 text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">
                                        <th class="px-5 py-3">Time</th>
                                        <th class="px-5 py-3">Order #</th>
                                        <th class="px-5 py-3">Method</th>
                                        <th class="px-5 py-3 text-right">Total Paid</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="order in recentOrders" :key="order.id" class="border-b border-slate-50 text-slate-900 last:border-0">
                                        <td class="px-5 py-3 text-slate-600">{{ formatTime(order.created_at) }}</td>
                                        <td class="px-5 py-3 font-medium">#{{ order.id }}</td>
                                        <td class="px-5 py-3">
                                            <span
                                                class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                                :class="order.payment_method === 'khqr' ? 'bg-sky-100 text-sky-800' : 'bg-emerald-100 text-emerald-800'"
                                            >
                                                {{ paymentLabel(order.payment_method) }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 text-right font-semibold">{{ formatUsd(Number(order.total_usd)) }}</td>
                                    </tr>
                                    <tr v-if="!recentOrders.length">
                                        <td colspan="4" class="px-5 py-8 text-center text-sm text-slate-500">No completed orders today.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
                        <div class="border-b border-slate-100 px-5 py-4">
                            <h2 class="text-sm font-semibold text-slate-900">Top Selling Drinks</h2>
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
                                    <div
                                        class="h-full rounded-full bg-emerald-500 transition-all"
                                        :style="{ width: barWidth(item.total_quantity, topSelling[0]?.total_quantity ?? 0) }"
                                    ></div>
                                </div>
                            </div>
                            <p v-if="!topSelling.length" class="py-6 text-center text-sm text-slate-500">No sales data for today.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
