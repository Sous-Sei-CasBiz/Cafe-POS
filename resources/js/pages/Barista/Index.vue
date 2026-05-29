<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';

interface Product {
    id: number;
    name: string;
}

interface OrderItem {
    id: number;
    quantity: number;
    selected_modifiers: string[] | null;
    product: Product;
}

interface Order {
    id: number;
    payment_method: 'cash' | 'khqr';
    created_at: string;
    items: OrderItem[];
}

const props = defineProps<{
    orders: Order[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Barista Queue',
        href: '/barista',
    },
];

const now = ref(Date.now());
const completingOrderId = ref<number | null>(null);

let timerId: number | undefined;
let pollId: number | undefined;

onMounted(() => {
    timerId = window.setInterval(() => {
        now.value = Date.now();
    }, 1000);

    pollId = window.setInterval(() => {
        router.reload({
            only: ['orders'],
            preserveScroll: true,
        });
    }, 5000);
});

onUnmounted(() => {
    if (timerId) {
        window.clearInterval(timerId);
    }
    if (pollId) {
        window.clearInterval(pollId);
    }
});

const queueCount = computed(() => props.orders.length);

const minutesAgo = (createdAt: string) => {
    const diffMs = Math.max(0, now.value - new Date(createdAt).getTime());
    const diffMinutes = Math.floor(diffMs / 60000);
    return diffMinutes;
};

const paymentLabel = (method: 'cash' | 'khqr') => (method === 'cash' ? 'Cash' : 'KHQR');

const isCriticalModifier = (modifier: string) => {
    const value = modifier.toLowerCase();
    return value.includes('% sugar') || value.includes('ice');
};

const completeOrder = (orderId: number) => {
    if (completingOrderId.value) {
        return;
    }

    completingOrderId.value = orderId;

    router.patch(route('orders.complete', orderId), undefined, {
        preserveScroll: true,
        onFinish: () => {
            completingOrderId.value = null;
        },
    });
};
</script>

<template>
    <Head title="Barista Queue" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="min-h-full bg-gradient-to-br from-rose-50 via-white to-sky-50 p-4 md:p-6">
            <div class="mx-auto max-w-7xl">
                <header class="mb-5 rounded-2xl border border-rose-100 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-rose-700">Kitchen Display</p>
                    <div class="mt-2 flex items-center justify-between gap-3">
                        <h1 class="text-2xl font-bold text-slate-900">Barista Live Order Queue</h1>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                            {{ queueCount }} preparing
                        </span>
                    </div>
                </header>

                <div v-if="orders.length" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <article v-for="order in orders" :key="order.id" class="flex min-h-[320px] flex-col rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="mb-3 flex items-start justify-between gap-2 border-b border-slate-100 pb-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Order #{{ order.id }}</p>
                                <p class="mt-1 text-lg font-bold text-slate-900">{{ minutesAgo(order.created_at) }}m ago</p>
                            </div>
                            <span
                                class="rounded-full px-2.5 py-1 text-xs font-bold"
                                :class="order.payment_method === 'khqr' ? 'bg-sky-100 text-sky-800' : 'bg-emerald-100 text-emerald-800'"
                            >
                                {{ paymentLabel(order.payment_method) }}
                            </span>
                        </div>

                        <div class="min-h-0 flex-1 space-y-3 overflow-y-auto pr-1">
                            <div v-for="item in order.items" :key="item.id" class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                                <p class="text-lg font-extrabold leading-tight text-slate-900">{{ item.quantity }}x {{ item.product.name }}</p>

                                <ul v-if="item.selected_modifiers?.length" class="mt-2 space-y-1">
                                    <li
                                        v-for="modifier in item.selected_modifiers"
                                        :key="`${item.id}-${modifier}`"
                                        class="text-sm"
                                        :class="isCriticalModifier(modifier) ? 'font-bold text-rose-700' : 'text-slate-700'"
                                    >
                                        - {{ modifier }}
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="mt-4 rounded-xl px-4 py-3 text-sm font-bold text-white transition"
                            :class="
                                completingOrderId === order.id
                                    ? 'cursor-not-allowed bg-slate-400'
                                    : 'bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99]'
                            "
                            :disabled="completingOrderId === order.id"
                            @click="completeOrder(order.id)"
                        >
                            {{ completingOrderId === order.id ? 'Updating...' : 'Mark as Completed' }}
                        </button>
                    </article>
                </div>

                <div v-else class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                    <p class="text-lg font-semibold text-slate-900">Queue is clear</p>
                    <p class="mt-1 text-sm text-slate-500">No drinks are currently in preparing status.</p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
