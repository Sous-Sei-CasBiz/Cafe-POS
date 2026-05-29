<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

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

const props = defineProps<{
    categories: Category[];
    exchangeRate: number;
}>();

const activeCategoryId = ref<number | null>(props.categories[0]?.id ?? null);

const activeCategory = computed(() => props.categories.find((category) => category.id === activeCategoryId.value) ?? null);
const filteredProducts = computed(() => activeCategory.value?.products ?? []);

const formatUsd = (value: string) => `$${Number(value).toFixed(2)}`;
const formatKhrRate = (value: number) => new Intl.NumberFormat('en-US').format(value);
</script>

<template>
    <Head title="POS Checkout" />

    <div class="h-screen overflow-hidden bg-slate-100">
        <div class="grid h-full grid-cols-1 lg:grid-cols-10">
            <section class="flex h-full min-h-0 flex-col border-b border-slate-200 bg-white lg:col-span-7 lg:border-b-0 lg:border-r">
                <header class="border-b border-slate-200 px-4 py-4 sm:px-6">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Exchange Rate</p>
                    <h1 class="mt-1 text-2xl font-bold text-slate-900">$1 = {{ formatKhrRate(exchangeRate) }} KHR</h1>
                </header>

                <div class="border-b border-slate-200 px-4 py-3 sm:px-6">
                    <div class="flex gap-2 overflow-x-auto pb-1">
                        <button
                            v-for="category in categories"
                            :key="category.id"
                            type="button"
                            class="whitespace-nowrap rounded-full border px-4 py-2 text-sm font-semibold transition"
                            :class="
                                activeCategoryId === category.id
                                    ? 'border-amber-400 bg-amber-100 text-amber-900'
                                    : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50'
                            "
                            @click="activeCategoryId = category.id"
                        >
                            {{ category.name }}
                        </button>
                    </div>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-6">
                    <div v-if="filteredProducts.length" class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">
                        <article
                            v-for="product in filteredProducts"
                            :key="product.id"
                            class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm"
                        >
                            <h2 class="line-clamp-2 text-base font-semibold text-slate-900">{{ product.name }}</h2>
                            <p class="mt-2 text-lg font-bold text-emerald-700">{{ formatUsd(product.base_price_usd) }}</p>
                            <p class="mt-3 text-xs font-medium text-slate-500">
                                {{ product.modifiers.length ? `${product.modifiers.length} modifiers available` : 'No modifiers' }}
                            </p>
                        </article>
                    </div>

                    <div v-else class="flex h-full items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50">
                        <p class="text-sm text-slate-500">No active products found for this category.</p>
                    </div>
                </div>
            </section>

            <aside class="flex h-full min-h-0 flex-col bg-slate-50 lg:col-span-3">
                <header class="border-b border-slate-200 px-4 py-4 sm:px-5">
                    <h2 class="text-xl font-bold text-slate-900">Current Order</h2>
                </header>

                <div class="flex min-h-0 flex-1 items-center justify-center px-5">
                    <p class="text-sm text-slate-500">Cart is empty</p>
                </div>

                <footer class="border-t border-slate-200 bg-white p-4 sm:p-5">
                    <div class="rounded-lg border border-dashed border-slate-300 p-4 text-center text-sm text-slate-500">Totals placeholder</div>
                </footer>
            </aside>
        </div>
    </div>
</template>
