<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { formatKhr, formatUsd } from '@/lib/format';
import { Head } from '@inertiajs/vue3';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

defineProps<{
    metrics: {
        gross_revenue_usd: number;
        gross_revenue_khr: number;
        total_orders_processed_today: number;
        active_pending_orders: number;
    };
}>();
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="min-h-full bg-gradient-to-br from-slate-50 via-white to-emerald-50 p-4 md:p-6">
            <div class="mx-auto max-w-6xl space-y-6">
                <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Operations Dashboard</p>
                    <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Today at a glance</h1>
                </header>

                <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-[0.15em] text-emerald-700">Gross Revenue (USD)</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ formatUsd(metrics.gross_revenue_usd) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-[0.15em] text-amber-700">Gross Revenue (KHR)</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ formatKhr(metrics.gross_revenue_khr) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-[0.15em] text-sky-700">Orders Processed Today</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ metrics.total_orders_processed_today }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-[0.15em] text-rose-700">Active Pending Queue</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ metrics.active_pending_orders }}</p>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
