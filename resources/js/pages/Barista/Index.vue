<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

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
    daily_number: number | null;
    payment_method: 'cash' | 'khqr';
    status: 'preparing' | 'ready';
    created_at: string;
    updated_at: string;
    items: OrderItem[];
}

const props = defineProps<{
    orders: Order[];
}>();

const now = ref(Date.now());
const selectedOrderId = ref<number | null>(null);
const completingOrderId = ref<number | null>(null);
const lastBumpedOrderId = ref<number | null>(null);
let undoTimeoutId: number | undefined;

const selectedOrder = computed(() => {
    if (selectedOrderId.value === null) return null;
    return props.orders.find(o => o.id === selectedOrderId.value) ?? null;
});

const queueCount = computed(() => props.orders.length);
const preparingOrders = computed(() => props.orders.filter(o => o.status === 'preparing'));
const readyOrders = computed(() => props.orders.filter(o => o.status === 'ready'));

const itemCountFor = (order: Order) => order.items.reduce((sum, item) => sum + item.quantity, 0);

const elapsed = (createdAt: string) => {
    const diffMs = Math.max(0, now.value - new Date(createdAt).getTime());
    const minutes = Math.floor(diffMs / 60000);
    const seconds = Math.floor((diffMs % 60000) / 1000);
    return `${minutes}m ${seconds}s`;
};

const paymentLabel = (method: 'cash' | 'khqr') => (method === 'cash' ? 'Cash' : 'KHQR');

const minutesAgoCritical = (createdAt: string) => {
    const diffMs = Math.max(0, now.value - new Date(createdAt).getTime());
    return Math.floor(diffMs / 60000) >= 10;
};

const modifierBadgeClass = (modifier: string) => {
    const v = modifier.toLowerCase();
    if (v.includes('% sugar') || v.includes('sugar')) return 'bg-rose-100 text-rose-800 border-rose-300';
    if (v.includes('ice')) return 'bg-sky-100 text-sky-800 border-sky-300';
    if (v.includes('regular') || v.includes('large')) return 'bg-amber-100 text-amber-800 border-amber-300';
    return 'bg-slate-100 text-slate-700 border-slate-200';
};

const playChime = () => {
    try {
        const ctx = new AudioContext();
        const nowTime = ctx.currentTime;
        const osc1 = ctx.createOscillator();
        const gain1 = ctx.createGain();
        osc1.type = 'sine';
        osc1.frequency.value = 880;
        gain1.gain.setValueAtTime(0.3, nowTime);
        gain1.gain.exponentialRampToValueAtTime(0.001, nowTime + 0.4);
        osc1.connect(gain1).connect(ctx.destination);
        osc1.start(nowTime);
        osc1.stop(nowTime + 0.4);

        const osc2 = ctx.createOscillator();
        const gain2 = ctx.createGain();
        osc2.type = 'sine';
        osc2.frequency.value = 1320;
        gain2.gain.setValueAtTime(0.2, nowTime + 0.15);
        gain2.gain.exponentialRampToValueAtTime(0.001, nowTime + 0.55);
        osc2.connect(gain2).connect(ctx.destination);
        osc2.start(nowTime + 0.15);
        osc2.stop(nowTime + 0.55);
    } catch {
        // Audio not available — silently skip
    }
};

const clearUndo = () => {
    lastBumpedOrderId.value = null;
    if (undoTimeoutId) {
        window.clearTimeout(undoTimeoutId);
        undoTimeoutId = undefined;
    }
};

const restoreOrder = () => {
    const id = lastBumpedOrderId.value;
    if (!id) return;
    clearUndo();
    router.patch(route('orders.restore', id), undefined, {
        preserveScroll: true,
        onSuccess: () => {
            selectedOrderId.value = id;
        },
    });
};

const markAsReady = () => {
    if (!selectedOrder.value || completingOrderId.value) return;
    const orderId = selectedOrder.value.id;
    completingOrderId.value = orderId;

    router.patch(route('orders.complete', orderId), undefined, {
        preserveScroll: true,
        onSuccess: () => {
            lastBumpedOrderId.value = orderId;
            undoTimeoutId = window.setTimeout(() => {
                clearUndo();
            }, 10000);
            const next = preparingOrders.value.find(o => o.id !== orderId);
            selectedOrderId.value = next?.id ?? readyOrders.value[0]?.id ?? null;
        },
        onFinish: () => {
            completingOrderId.value = null;
        },
    });
};

const handoverOrder = () => {
    if (!selectedOrder.value || completingOrderId.value) return;
    const orderId = selectedOrder.value.id;
    completingOrderId.value = orderId;

    router.patch(route('orders.handover', orderId), undefined, {
        preserveScroll: true,
        onSuccess: () => {
            const next = readyOrders.value.find(o => o.id !== orderId);
            selectedOrderId.value = next?.id ?? preparingOrders.value[0]?.id ?? null;
        },
        onFinish: () => {
            completingOrderId.value = null;
        },
    });
};

let timerId: number | undefined;
let pollId: number | undefined;

onMounted(() => {
    if (props.orders.length > 0 && selectedOrderId.value === null) {
        selectedOrderId.value = props.orders[0].id;
    }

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
    if (timerId) window.clearInterval(timerId);
    if (pollId) window.clearInterval(pollId);
});

watch(
    () => props.orders,
    (newOrders, oldOrders) => {
        if (newOrders.length > oldOrders.length) {
            playChime();
        }
        if (selectedOrderId.value !== null && !newOrders.find(o => o.id === selectedOrderId.value)) {
            selectedOrderId.value = newOrders.length > 0 ? newOrders[0].id : null;
        }
    },
);
</script>

<template>
    <Head title="Barista KDS" />

    <div class="flex h-screen overflow-hidden bg-slate-100">
        <!-- Left Queue Sidebar (35%) -->
        <aside class="flex w-[35%] min-w-[340px] flex-col border-r border-slate-200 bg-white">
            <header class="border-b border-slate-200 px-5 py-4">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-rose-700">Kitchen Display</p>
                <div class="mt-1 flex items-center justify-between">
                    <h1 class="text-xl font-bold text-slate-900">Order Queue</h1>
                    <span class="rounded-full bg-rose-100 px-3 py-1 text-xs font-bold text-rose-800">
                        {{ queueCount }} active
                    </span>
                </div>
                <div
                    v-if="lastBumpedOrderId !== null"
                    class="mt-3 flex items-center justify-between rounded-lg bg-slate-800 px-4 py-2.5 text-sm text-white shadow-md"
                >
                    <span class="font-medium">Order marked as ready.</span>
                    <button
                        type="button"
                        class="rounded-md bg-white px-3 py-1 text-xs font-bold text-slate-900 transition hover:bg-slate-100 active:scale-95"
                        @click="restoreOrder"
                    >
                        Undo
                    </button>
                </div>
            </header>

            <div class="flex-1 overflow-y-auto px-4 py-4">
                <!-- Preparing Queue -->
                <div v-if="preparingOrders.length">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-[0.15em] text-slate-500">Preparing</p>
                    <div class="space-y-3">
                        <button
                            v-for="order in preparingOrders"
                            :key="order.id"
                            type="button"
                            class="w-full rounded-xl border-2 p-4 text-left shadow-sm transition hover:shadow-md"
                            :class="
                                selectedOrderId === order.id
                                    ? 'border-emerald-500 bg-emerald-50 shadow-md'
                                    : 'border-slate-200 bg-white hover:border-slate-300'
                            "
                            @click="selectedOrderId = order.id"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">Order #{{ order.daily_number ?? order.id }}</p>
                                    <p class="mt-0.5 text-2xl font-black text-slate-900">{{ itemCountFor(order) }} items</p>
                                </div>
                                <span
                                    class="shrink-0 rounded-full px-2.5 py-1 text-xs font-bold"
                                    :class="order.payment_method === 'khqr' ? 'bg-sky-100 text-sky-800' : 'bg-emerald-100 text-emerald-800'"
                                >
                                    {{ paymentLabel(order.payment_method) }}
                                </span>
                            </div>
                            <p class="mt-3 text-sm font-semibold text-slate-600">
                                <span class="inline-block w-2 h-2 rounded-full mr-1.5" :class="minutesAgoCritical(order.created_at) ? 'bg-rose-500 animate-pulse' : 'bg-emerald-400'"></span>
                                {{ elapsed(order.created_at) }}
                            </p>
                        </button>
                    </div>
                </div>

                <!-- Ready for Pickup -->
                <div v-if="readyOrders.length" class="mt-6">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-[0.15em] text-emerald-600">Ready for Pickup</p>
                    <div class="space-y-2">
                        <div
                            v-for="order in readyOrders"
                            :key="'ready-'+order.id"
                            class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3"
                        >
                            <div>
                                <p class="text-sm font-bold text-emerald-900">Order #{{ order.daily_number ?? order.id }}</p>
                                <p class="text-xs text-emerald-700">{{ itemCountFor(order) }} items &middot; {{ paymentLabel(order.payment_method) }}</p>
                            </div>
                            <button
                                type="button"
                                class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-emerald-800 active:scale-95"
                                :disabled="completingOrderId !== null"
                                @click="selectedOrderId = order.id"
                            >
                                Handed Over
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="!orders.length" class="flex items-center justify-center h-full">
                    <div class="text-center">
                        <p class="text-lg font-bold text-slate-900">Queue is clear</p>
                        <p class="mt-1 text-sm text-slate-500">No drinks are currently preparing.</p>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Workspace Panel (65%) -->
        <div class="flex flex-1 flex-col min-w-0">
            <!-- Empty State -->
            <div v-if="!selectedOrder" class="flex flex-1 items-center justify-center px-6">
                <div class="max-w-md text-center">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-slate-200">
                        <svg class="h-8 w-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                    </div>
                    <p class="text-xl font-bold text-slate-900">Select an order to begin preparing</p>
                    <p class="mt-2 text-sm text-slate-500">Choose an order from the queue on the left to view its contents and mark it as served.</p>
                </div>
            </div>

            <!-- Active Prep View -->
            <div v-else class="flex flex-1 flex-col min-w-0">
                <div class="flex-1 overflow-y-auto px-6 py-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Order #{{ selectedOrder.daily_number ?? selectedOrder.id }}</p>
                            <h2 class="mt-1 text-3xl font-black text-slate-900">{{ itemCountFor(selectedOrder) }} Items</h2>
                        </div>
                        <span
                            class="shrink-0 rounded-full px-3 py-1.5 text-sm font-bold"
                            :class="selectedOrder.payment_method === 'khqr' ? 'bg-sky-100 text-sky-800' : 'bg-emerald-100 text-emerald-800'"
                        >
                            {{ paymentLabel(selectedOrder.payment_method) }}
                        </span>
                    </div>

                    <div class="mt-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-sm font-semibold text-amber-800">
                            <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                            {{ elapsed(selectedOrder.created_at) }}
                        </span>
                    </div>

                    <div class="mt-6 space-y-4">
                        <div v-for="item in selectedOrder.items" :key="item.id" class="rounded-2xl border-2 border-slate-200 bg-white p-5 shadow-sm">
                            <div class="flex items-start gap-4">
                                <span class="shrink-0 text-5xl font-black text-rose-600">{{ item.quantity }}x</span>
                                <div class="min-w-0">
                                    <p class="text-2xl font-extrabold leading-tight text-slate-900">{{ item.product.name }}</p>
                                    <div v-if="item.selected_modifiers?.length" class="mt-3 flex flex-wrap gap-2">
                                        <span
                                            v-for="modifier in item.selected_modifiers"
                                            :key="`${item.id}-${modifier}`"
                                            class="rounded-lg border px-3 py-1.5 text-sm font-bold"
                                            :class="modifierBadgeClass(modifier)"
                                        >
                                            {{ modifier }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bottom Action Bar -->
                <footer class="border-t border-slate-200 bg-white px-6 py-4">
                    <button
                        v-if="selectedOrder.status === 'preparing'"
                        type="button"
                        :disabled="completingOrderId !== null"
                        class="w-full rounded-xl px-6 py-4 text-lg font-black tracking-wide text-white transition active:scale-[0.98]"
                        :class="
                            completingOrderId !== null
                                ? 'cursor-not-allowed bg-slate-400'
                                : 'bg-emerald-600 hover:bg-emerald-700 shadow-lg hover:shadow-xl'
                        "
                        @click="markAsReady"
                    >
                        <span v-if="completingOrderId !== null" class="inline-flex items-center gap-2">
                            <span class="h-5 w-5 animate-spin rounded-full border-2 border-white/70 border-t-transparent"></span>
                            UPDATING...
                        </span>
                        <span v-else>MARK AS READY</span>
                    </button>
                    <button
                        v-else
                        type="button"
                        :disabled="completingOrderId !== null"
                        class="w-full rounded-xl px-6 py-4 text-lg font-black tracking-wide text-white transition active:scale-[0.98]"
                        :class="
                            completingOrderId !== null
                                ? 'cursor-not-allowed bg-slate-400'
                                : 'bg-sky-700 hover:bg-sky-800 shadow-lg hover:shadow-xl'
                        "
                        @click="handoverOrder"
                    >
                        <span v-if="completingOrderId !== null" class="inline-flex items-center gap-2">
                            <span class="h-5 w-5 animate-spin rounded-full border-2 border-white/70 border-t-transparent"></span>
                            UPDATING...
                        </span>
                        <span v-else>HANDED OVER</span>
                    </button>
                </footer>
            </div>
        </div>
    </div>
</template>
