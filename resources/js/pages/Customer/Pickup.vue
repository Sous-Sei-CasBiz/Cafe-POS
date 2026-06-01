<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';

interface Order {
    id: number;
    daily_number: number | null;
    status: 'preparing' | 'ready';
    created_at: string;
    updated_at: string;
}

const props = defineProps<{
    orders: Order[];
}>();

const now = ref(Date.now());

const preparingOrders = computed(() =>
    props.orders.filter(o => o.status === 'preparing'),
);

const readyOrders = computed(() =>
    props.orders.filter(o => o.status === 'ready' && now.value - new Date(o.updated_at).getTime() < 120000),
);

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
    if (timerId) window.clearInterval(timerId);
    if (pollId) window.clearInterval(pollId);
});
</script>

<template>
    <Head title="Order Status" />

    <div class="flex h-screen w-screen overflow-hidden bg-slate-950 text-white">
        <!-- Left: Preparing -->
        <div class="flex w-1/2 flex-col border-r border-slate-800">
            <div class="flex shrink-0 items-center justify-center border-b border-slate-800 px-8 py-6">
                <div class="text-center">
                    <p class="text-sm font-semibold uppercase tracking-[0.3em] text-amber-400">Preparing</p>
                    <p class="mt-1 text-xs font-medium text-slate-500 tracking-[0.2em]">កំពុងឆុង</p>
                </div>
            </div>

            <div class="flex flex-1 items-start justify-center overflow-y-auto px-6 py-8">
                <div v-if="preparingOrders.length" class="grid w-full max-w-2xl grid-cols-3 gap-5">
                    <div
                        v-for="order in preparingOrders"
                        :key="order.id"
                        class="flex aspect-square items-center justify-center rounded-2xl border-2 border-slate-700 bg-slate-900 shadow-lg"
                    >
                        <span class="text-6xl font-black tracking-tight text-slate-100">{{ order.daily_number ?? order.id }}</span>
                    </div>
                </div>
                <div v-else class="mt-20 text-center">
                    <p class="text-2xl font-bold text-slate-600">No orders in progress</p>
                    <p class="mt-2 text-sm text-slate-700">New orders will appear here automatically.</p>
                </div>
            </div>
        </div>

        <!-- Right: Ready for Pickup -->
        <div class="flex w-1/2 flex-col">
            <div class="flex shrink-0 items-center justify-center border-b border-slate-800 px-8 py-6">
                <div class="text-center">
                    <p class="text-sm font-semibold uppercase tracking-[0.3em] text-emerald-400">Ready for Pickup</p>
                    <p class="mt-1 text-xs font-medium text-slate-500 tracking-[0.2em]">អញ្ជើញទទួល</p>
                </div>
            </div>

            <div class="flex flex-1 items-start justify-center overflow-y-auto px-6 py-8">
                <TransitionGroup v-if="readyOrders.length" name="ready-fade" tag="div" class="grid w-full max-w-2xl grid-cols-2 gap-6">
                    <div
                        v-for="order in readyOrders"
                        :key="order.id"
                        class="flex aspect-square animate-pulse items-center justify-center rounded-2xl border-2 border-emerald-500/40 bg-emerald-900/20 shadow-[0_0_30px_rgba(52,211,153,0.15)]"
                    >
                        <span class="text-7xl font-black tracking-tight text-emerald-400">{{ order.daily_number ?? order.id }}</span>
                    </div>
                </TransitionGroup>
                <div v-else class="mt-20 text-center">
                    <p class="text-2xl font-bold text-slate-600">All orders served</p>
                    <p class="mt-2 text-sm text-slate-700">Ready orders will appear here.</p>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.ready-fade-leave-active {
    transition: all 0.55s ease;
}

.ready-fade-leave-to {
    opacity: 0;
    transform: translateX(40px) scale(0.96);
}
</style>
