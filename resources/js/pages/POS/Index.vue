<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Trash2 } from 'lucide-vue-next';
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

interface CartItem {
    id: number;
    name: string;
    base_price_usd: string;
    quantity: number;
}

const props = defineProps<{
    categories: Category[];
    exchangeRate: number;
}>();

const activeCategoryId = ref<number | null>(props.categories[0]?.id ?? null);

const activeCategory = computed(() => props.categories.find((category) => category.id === activeCategoryId.value) ?? null);
const filteredProducts = computed(() => activeCategory.value?.products ?? []);

const cart = ref<CartItem[]>([]);

const addToCart = (product: Product) => {
    const existingItem = cart.value.find((item) => item.id === product.id);

    if (existingItem) {
        existingItem.quantity += 1;
        return;
    }

    cart.value.push({
        id: product.id,
        name: product.name,
        base_price_usd: product.base_price_usd,
        quantity: 1,
    });
};

const incrementQuantity = (itemId: number) => {
    const item = cart.value.find((entry) => entry.id === itemId);

    if (item) {
        item.quantity += 1;
    }
};

const decrementQuantity = (itemId: number) => {
    const item = cart.value.find((entry) => entry.id === itemId);

    if (!item) {
        return;
    }

    if (item.quantity <= 1) {
        cart.value = cart.value.filter((entry) => entry.id !== itemId);
        return;
    }

    item.quantity -= 1;
};

const removeItem = (itemId: number) => {
    cart.value = cart.value.filter((item) => item.id !== itemId);
};

const itemSubtotalUsd = (item: CartItem) => Number(item.base_price_usd) * item.quantity;

const totalUsd = computed(() => cart.value.reduce((sum, item) => sum + itemSubtotalUsd(item), 0));
const totalKhr = computed(() => Math.round(totalUsd.value * props.exchangeRate));

const formatUsd = (value: number | string) => `$${Number(value).toFixed(2)}`;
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
                            class="cursor-pointer rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md active:scale-[0.99]"
                            @click="addToCart(product)"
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

                <div class="min-h-0 flex-1 overflow-y-auto px-4 py-4 sm:px-5">
                    <TransitionGroup name="cart" tag="div" class="space-y-3">
                        <article v-for="item in cart" :key="item.id" class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="text-sm font-semibold text-slate-900">{{ item.name }}</h3>
                                    <p class="mt-1 text-sm font-medium text-emerald-700">{{ formatUsd(itemSubtotalUsd(item)) }}</p>
                                </div>
                                <button
                                    type="button"
                                    class="rounded-full p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                    @click="removeItem(item.id)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </div>

                            <div class="mt-3 flex items-center gap-2">
                                <button
                                    type="button"
                                    class="flex h-8 w-8 items-center justify-center rounded-full border border-slate-300 bg-white text-base font-bold text-slate-700 transition hover:bg-slate-100"
                                    @click="decrementQuantity(item.id)"
                                >
                                    -
                                </button>
                                <span class="w-8 text-center text-sm font-semibold text-slate-900">{{ item.quantity }}</span>
                                <button
                                    type="button"
                                    class="flex h-8 w-8 items-center justify-center rounded-full border border-slate-300 bg-white text-base font-bold text-slate-700 transition hover:bg-slate-100"
                                    @click="incrementQuantity(item.id)"
                                >
                                    +
                                </button>
                            </div>
                        </article>
                    </TransitionGroup>

                    <div v-if="!cart.length" class="flex h-full items-center justify-center">
                        <p class="text-sm text-slate-500">Cart is empty</p>
                    </div>
                </div>

                <footer class="border-t border-slate-200 bg-white p-4 sm:p-5">
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <div class="flex items-center justify-between text-sm text-slate-600">
                            <span>Total (USD)</span>
                            <span class="font-semibold text-slate-900">{{ formatUsd(totalUsd) }}</span>
                        </div>
                        <div class="mt-2 flex items-center justify-between text-sm text-slate-600">
                            <span>Total (KHR)</span>
                            <span class="font-semibold text-slate-900">{{ formatKhrRate(totalKhr) }} KHR</span>
                        </div>
                        <p class="mt-3 text-sm font-semibold text-slate-900">Total: {{ formatUsd(totalUsd) }} / {{ formatKhrRate(totalKhr) }} KHR</p>
                    </div>
                    <button
                        type="button"
                        disabled
                        class="mt-4 w-full cursor-not-allowed rounded-xl bg-slate-300 px-4 py-3 text-sm font-semibold text-white opacity-80"
                    >
                        Proceed to Payment
                    </button>
                </footer>
            </aside>
        </div>
    </div>
</template>

<style scoped>
.cart-enter-active,
.cart-leave-active {
    transition: all 0.2s ease;
}

.cart-enter-from,
.cart-leave-to {
    opacity: 0;
    transform: translateY(6px);
}
</style>
