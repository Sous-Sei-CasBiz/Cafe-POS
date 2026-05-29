<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';

interface Modifier {
    id: number;
    group_name: string;
    name: string;
    price_adjustment_usd: string;
}

interface Product {
    id: number;
    name: string;
    base_price_usd: string;
    is_active: boolean;
    modifiers: Modifier[];
}

interface Category {
    id: number;
    name: string;
    sort_order: number;
    products: Product[];
}

defineProps<{
    categories: Category[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Menu Catalog',
        href: '/admin/menu',
    },
];

const formatUsd = (value: string) => `$${Number(value).toFixed(2)}`;
</script>

<template>
    <Head title="Menu Catalog" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="min-h-full bg-gradient-to-br from-amber-50 via-white to-emerald-50 p-4 md:p-6">
            <div class="mx-auto max-w-6xl space-y-6">
                <header class="rounded-2xl border border-amber-100 bg-white/90 p-6 shadow-sm backdrop-blur">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-amber-700">Admin</p>
                    <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Menu Catalog</h1>
                    <p class="mt-2 text-sm text-slate-600">Read-only catalog preview powered by Inertia data from Laravel.</p>
                </header>

                <section v-for="category in categories" :key="category.id" class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xl font-semibold text-slate-900">{{ category.name }}</h2>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">
                            {{ category.products.length }} products
                        </span>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        <article
                            v-for="product in category.products"
                            :key="product.id"
                            class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:shadow-md"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="text-base font-semibold text-slate-900">{{ product.name }}</h3>
                                <span
                                    class="rounded-full px-2.5 py-1 text-xs font-semibold"
                                    :class="product.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                                >
                                    {{ product.is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>

                            <p class="mt-2 text-lg font-bold text-amber-700">{{ formatUsd(product.base_price_usd) }}</p>

                            <div class="mt-4 flex flex-wrap gap-2" v-if="product.modifiers.length">
                                <span
                                    v-for="modifier in product.modifiers"
                                    :key="modifier.id"
                                    class="rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-700"
                                >
                                    {{ modifier.group_name }}: {{ modifier.name }}
                                </span>
                            </div>
                            <p v-else class="mt-4 text-xs text-slate-500">No modifiers configured.</p>
                        </article>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
