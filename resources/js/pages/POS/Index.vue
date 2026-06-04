<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Settings, Trash2 } from 'lucide-vue-next';
import QrcodeVue from 'qrcode.vue';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { formatKhr, formatKhrRate, formatUsd } from '@/lib/format';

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
    image_url: string | null;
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
    key: string;
    product_id: number;
    name: string;
    base_price_usd: string;
    modifier_adjustment_usd: number;
    selected_options: string[];
    quantity: number;
}

type PaymentMethod = 'cash' | 'khqr';

interface POSPageProps {
    flash?: {
        success?: string;
        daily_number?: number | string;
    };
}

const props = defineProps<{
    categories: Category[];
    exchangeRate: number;
}>();

const activeCategoryId = ref<number | null>(props.categories[0]?.id ?? null);

const activeCategory = computed(() => props.categories.find((category) => category.id === activeCategoryId.value) ?? null);
const filteredProducts = computed(() => activeCategory.value?.products ?? []);

const cart = ref<CartItem[]>([]);
const activeProductForModifiers = ref<Product | null>(null);
const showPaymentModal = ref(false);
const paymentMethod = ref<PaymentMethod>('cash');
const cashReceivedUsd = ref<string>('');
const cashReceivedKhr = ref<string>('');
const isSubmittingOrder = ref(false);
const localSuccessMessage = ref('');
const networkError = ref<string | null>(null);
const isOffline = ref(!navigator.onLine);
const paymentReference = ref('');
const receiptData = ref<{
    items: { name: string; quantity: number; options: string[]; unitPrice: number; subtotal: number }[];
    totalUsd: number;
    totalKhr: number;
    exchangeRate: number;
    paymentMethod: string;
    orderRef: string;
    dailyNumber: string | null;
} | null>(null);

const showSettings = ref(false);

const storedPrintSetting = (() => {
    try { return localStorage.getItem('pos_print_enabled'); } catch { return null; }
})();
const printEnabled = ref(storedPrintSetting !== 'false');
const togglePrint = () => {
    printEnabled.value = !printEnabled.value;
    try { localStorage.setItem('pos_print_enabled', String(printEnabled.value)); } catch {}
};

const storedRate = (() => {
    try { return localStorage.getItem('pos_exchange_rate'); } catch { return null; }
})();
const exchangeRateInput = ref<number>(storedRate ? Number(storedRate) : props.exchangeRate);
watch(exchangeRateInput, (val) => {
    try { localStorage.setItem('pos_exchange_rate', String(val)); } catch {}
});

const activeKhqrCode = computed(() => showPaymentModal.value && paymentMethod.value === 'khqr' ? khqrPayload.value : null);
const currentOrderNumber = ref<string | null>(null);

const channelName = 'pos_display_channel';
const posChannel = new BroadcastChannel(channelName);
console.log('POS Cashier Channel Initialized:', channelName);

const effectiveExchangeRate = computed(() => exchangeRateInput.value || props.exchangeRate);

const broadcastState = () => {
    if (currentOrderNumber.value && cart.value.length > 0) {
        currentOrderNumber.value = null;
    }
    const payload = {
        cart: JSON.parse(JSON.stringify(cart.value || [])),
        isPaying: !!showPaymentModal.value,
        khqrData: activeKhqrCode.value || null,
        completedDailyNumber: currentOrderNumber.value || null,
        exchangeRate: effectiveExchangeRate.value,
    };
    console.log('POS Cashier Broadcasting Payload:', payload);
    posChannel.postMessage(payload);
};

watch([cart, showPaymentModal, activeKhqrCode, currentOrderNumber], () => {
    broadcastState();
}, { deep: true, immediate: true });

posChannel.onmessage = (event) => {
    if (event.data && event.data.type === 'REQUEST_INITIAL_STATE') {
        console.log('POS Cashier received handshake request. Replying...');
        broadcastState();
    }
};

const handleOnline = () => { isOffline.value = false; };
const handleOffline = () => { isOffline.value = true; };

onMounted(() => {
    window.addEventListener('online', handleOnline);
    window.addEventListener('offline', handleOffline);
});

onUnmounted(() => {
    window.removeEventListener('online', handleOnline);
    window.removeEventListener('offline', handleOffline);
    posChannel.close();
});

const singleChoiceGroupNames = new Set(['Size', 'Sweetness Level', 'Ice Level']);

const productModifierGroups = computed(() => {
    if (!activeProductForModifiers.value) return {} as Record<string, Modifier[]>;
    const groups: Record<string, Modifier[]> = {};
    for (const m of activeProductForModifiers.value.modifiers) {
        if (!groups[m.group_name]) groups[m.group_name] = [];
        groups[m.group_name].push(m);
    }
    return groups;
});

const selectedSingleIds = ref<Record<string, number>>({});
const selectedMultiIds = ref<Record<string, number[]>>({});

const resetModifierSelections = () => {
    selectedSingleIds.value = {};
    selectedMultiIds.value = {};
};

const openModifierModal = (product: Product) => {
    activeProductForModifiers.value = product;
    resetModifierSelections();
    for (const [group, modifiers] of Object.entries(productModifierGroups.value)) {
        if (singleChoiceGroupNames.has(group)) {
            selectedSingleIds.value[group] = modifiers[0]?.id;
        } else {
            selectedMultiIds.value[group] = [];
        }
    }
};

const closeModifierModal = () => {
    activeProductForModifiers.value = null;
};

const cartItemKeyFromSelections = (productId: number) => {
    const ids: number[] = [];
    for (const id of Object.values(selectedSingleIds.value)) {
        ids.push(id);
    }
    for (const groupIds of Object.values(selectedMultiIds.value)) {
        ids.push(...groupIds);
    }
    ids.sort((a, b) => a - b);
    return `${productId}_${ids.join('-') || 'default'}`;
};

const pushOrIncrementCart = (item: CartItem) => {
    const existingItem = cart.value.find((entry) => entry.key === item.key);

    if (existingItem) {
        existingItem.quantity += 1;
        return;
    }

    cart.value.push(item);
};

const addToCart = (product: Product) => {
    if (currentOrderNumber.value) {
        currentOrderNumber.value = null;
        receiptData.value = null;
        broadcastState();
    }

    if (product.modifiers.length > 0) {
        openModifierModal(product);
        return;
    }

    pushOrIncrementCart({
        key: `${product.id}_default`,
        product_id: product.id,
        name: product.name,
        base_price_usd: product.base_price_usd,
        modifier_adjustment_usd: 0,
        selected_options: [],
        quantity: 1,
    });
};

const addCustomizedProductToCart = () => {
    const product = activeProductForModifiers.value;
    if (!product) return;

    if (currentOrderNumber.value) {
        currentOrderNumber.value = null;
        receiptData.value = null;
        broadcastState();
    }

    const selectedOptions: string[] = [];
    let adjustment = 0;

    for (const [group, id] of Object.entries(selectedSingleIds.value)) {
        const modifier = product.modifiers.find(m => m.id === id);
        if (modifier) {
            selectedOptions.push(modifier.name);
            adjustment += Number(modifier.price_adjustment_usd);
        }
    }

    for (const [group, ids] of Object.entries(selectedMultiIds.value)) {
        for (const id of ids) {
            const modifier = product.modifiers.find(m => m.id === id);
            if (modifier) {
                selectedOptions.push(modifier.name);
                adjustment += Number(modifier.price_adjustment_usd);
            }
        }
    }

    pushOrIncrementCart({
        key: cartItemKeyFromSelections(product.id),
        product_id: product.id,
        name: product.name,
        base_price_usd: product.base_price_usd,
        modifier_adjustment_usd: adjustment,
        selected_options: selectedOptions,
        quantity: 1,
    });

    closeModifierModal();
};

const incrementQuantity = (itemKey: string) => {
    const item = cart.value.find((entry) => entry.key === itemKey);

    if (item) {
        item.quantity += 1;
    }
};

const decrementQuantity = (itemKey: string) => {
    const item = cart.value.find((entry) => entry.key === itemKey);

    if (!item) {
        return;
    }

    if (item.quantity <= 1) {
        cart.value = cart.value.filter((entry) => entry.key !== itemKey);
        return;
    }

    item.quantity -= 1;
};

const removeItem = (itemKey: string) => {
    cart.value = cart.value.filter((item) => item.key !== itemKey);
};

const itemUnitTotalUsd = (item: CartItem) => Number(item.base_price_usd) + item.modifier_adjustment_usd;
const itemSubtotalUsd = (item: CartItem) => itemUnitTotalUsd(item) * item.quantity;

const totalUsd = computed(() => cart.value.reduce((sum, item) => sum + itemSubtotalUsd(item), 0));
const totalKhr = computed(() => Math.round(totalUsd.value * effectiveExchangeRate.value));
const parsedCashUsd = computed(() => {
    const value = Number(cashReceivedUsd.value || 0);
    return Number.isFinite(value) && value > 0 ? value : 0;
});
const parsedCashKhr = computed(() => {
    const value = Number(cashReceivedKhr.value || 0);
    return Number.isFinite(value) && value > 0 ? value : 0;
});
const totalCashReceivedInUsd = computed(() => parsedCashUsd.value + parsedCashKhr.value / effectiveExchangeRate.value);
const changeDueUsd = computed(() => totalCashReceivedInUsd.value - totalUsd.value);
const isCashCovered = computed(() => changeDueUsd.value >= -0.00001);
const roundedChangeKhr = computed(() => {
    if (changeDueUsd.value <= 0) {
        return 0;
    }

    return Math.round((changeDueUsd.value * effectiveExchangeRate.value) / 100) * 100;
});
const smartSplitChange = computed(() => {
    if (changeDueUsd.value <= 0) {
        return { usd: 0, khr: 0 };
    }

    const usdWhole = Math.floor(changeDueUsd.value);
    const remainderUsd = changeDueUsd.value - usdWhole;
    const khr = Math.round((remainderUsd * effectiveExchangeRate.value) / 100) * 100;

    return { usd: usdWhole, khr };
});
const canCompleteOrder = computed(() => {
    if (paymentMethod.value === 'khqr') {
        return totalUsd.value > 0;
    }

    return isCashCovered.value && totalUsd.value > 0;
});
const khqrAmountKhr = computed(() => Math.max(totalKhr.value, 0));
const khqrAmountUsd = computed(() => Number(totalUsd.value.toFixed(2)));

const formatCartOption = (option: string) => {
    const value = option.trim().toLowerCase();
    if (value === 'regular') return 'Regular Size';
    if (value === 'large') return 'Large Size';
    return option;
};

const formatCartOptions = (options: string[]) => {
    return options.map(formatCartOption).join(', ');
};

const formatCartOptionsForReceipt = (options: string[]) => {
    return options.map(formatCartOption).join(', ');
};

const buildTlv = (id: string, value: string) => `${id}${String(value.length).padStart(2, '0')}${value}`;

const buildMockKhqrPayload = () => {
    const payloadFormatIndicator = buildTlv('00', '01');
    const pointOfInitiationMethod = buildTlv('01', '12');
    const merchantAccount = buildTlv('29', `${buildTlv('00', 'bakong')}${buildTlv('01', 'cafe.pos.demo')}`);
    const merchantCategoryCode = buildTlv('52', '5812');
    const transactionCurrency = buildTlv('53', '116');
    const transactionAmount = buildTlv('54', String(khqrAmountKhr.value));
    const countryCode = buildTlv('58', 'KH');
    const merchantName = buildTlv('59', 'Cafe POS Demo');
    const merchantCity = buildTlv('60', 'Phnom Penh');
    const additionalData = buildTlv('62', `${buildTlv('01', paymentReference.value || 'POS000001')}`);
    const mockCrc = buildTlv('63', 'ABCD');

    return `${payloadFormatIndicator}${pointOfInitiationMethod}${merchantAccount}${merchantCategoryCode}${transactionCurrency}${transactionAmount}${countryCode}${merchantName}${merchantCity}${additionalData}${mockCrc}`;
};

const khqrPayload = computed(() => buildMockKhqrPayload());
const modalItemTotalUsd = computed(() => {
    const product = activeProductForModifiers.value;
    if (!product) return 0;

    let adjustment = 0;
    for (const id of Object.values(selectedSingleIds.value)) {
        const modifier = product.modifiers.find(m => m.id === id);
        if (modifier) adjustment += Number(modifier.price_adjustment_usd);
    }
    for (const ids of Object.values(selectedMultiIds.value)) {
        for (const id of ids) {
            const modifier = product.modifiers.find(m => m.id === id);
            if (modifier) adjustment += Number(modifier.price_adjustment_usd);
        }
    }

    return Number(product.base_price_usd) + adjustment;
});

const openPaymentModal = () => {
    paymentMethod.value = 'cash';
    cashReceivedUsd.value = '';
    cashReceivedKhr.value = '';
    paymentReference.value = `POS-${Date.now().toString().slice(-8)}`;
    showPaymentModal.value = true;
};

const closePaymentModal = () => {
    showPaymentModal.value = false;
};

const printReceipt = () => {
    setTimeout(() => {
        window.print();
    }, 50);
};

const submitOrder = (forcedPaymentMethod?: PaymentMethod) => {
    const effectivePaymentMethod: PaymentMethod = forcedPaymentMethod === 'cash' || forcedPaymentMethod === 'khqr' ? forcedPaymentMethod : paymentMethod.value;

    if ((!canCompleteOrder.value && !forcedPaymentMethod) || isSubmittingOrder.value || cart.value.length === 0) {
        return;
    }

    if (isOffline.value) {
        networkError.value = 'You are currently offline. Check your network connection and try again. Your cart has been preserved.';
        return;
    }

    networkError.value = null;
    isSubmittingOrder.value = true;

    receiptData.value = {
        items: cart.value.map((item) => ({
            name: item.name,
            quantity: item.quantity,
            options: item.selected_options,
            unitPrice: itemUnitTotalUsd(item),
            subtotal: itemSubtotalUsd(item),
        })),
        totalUsd: totalUsd.value,
        totalKhr: totalKhr.value,
        exchangeRate: effectiveExchangeRate.value,
        paymentMethod: effectivePaymentMethod,
        orderRef: paymentReference.value,
        dailyNumber: null,
    };

    router.post(
        route('orders.store'),
        {
            total_usd: Number(totalUsd.value.toFixed(2)),
            total_khr: totalKhr.value,
            exchange_rate: effectiveExchangeRate.value,
            payment_method: effectivePaymentMethod,
            cart: cart.value.map((item) => ({
                product_id: item.product_id,
                quantity: item.quantity,
                base_price_usd: Number(item.base_price_usd),
                modifier_adjustment_usd: item.modifier_adjustment_usd,
                selected_options: item.selected_options,
            })),
        },
        {
            onSuccess: (page) => {
                const successPage = page as { props?: POSPageProps };
                const orderNumber = successPage.props?.flash?.daily_number;

                if (receiptData.value) {
                    receiptData.value.dailyNumber = orderNumber ? String(orderNumber) : null;
                }

                currentOrderNumber.value = orderNumber ? String(orderNumber) : null;
                broadcastState();

                if (printEnabled.value && receiptData.value) {
                    setTimeout(() => { window.print(); }, 80);
                }

                setTimeout(() => {
                    cart.value = [];
                    closePaymentModal();
                    receiptData.value = null;
                }, 200);

                const displayMsg = orderNumber ? `Order #${orderNumber} Sent to Customer Display` : 'Order Completed Successfully';
                localSuccessMessage.value = displayMsg;
                setTimeout(() => {
                    localSuccessMessage.value = '';
                }, 2500);
            },
            onError: (errors) => {
                networkError.value = 'Network or server error. Your cart is preserved. Please try again.';
                receiptData.value = null;
            },
            onFinish: () => {
                isSubmittingOrder.value = false;
                if (!navigator.onLine) {
                    isOffline.value = true;
                    if (!networkError.value) {
                        networkError.value = 'Network connection lost during submission. Your cart has been preserved.';
                    }
                }
            },
        },
    );
};
</script>

<template>
    <Head title="POS Checkout" />

    <div class="h-screen overflow-hidden bg-slate-100">
        <div v-if="localSuccessMessage" class="pointer-events-none fixed right-4 top-4 z-[80] rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-lg">
            {{ localSuccessMessage }}
        </div>
        <div v-if="networkError" class="fixed right-4 top-16 z-[80] flex items-center gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800 shadow-lg">
            <span class="h-2 w-2 rounded-full bg-rose-500 animate-pulse"></span>
            <span>{{ networkError }}</span>
            <button
                type="button"
                class="ml-2 rounded-md border border-rose-300 bg-white px-3 py-1 text-xs font-semibold text-rose-700 transition hover:bg-rose-100"
                :disabled="isSubmittingOrder"
                @click="submitOrder()"
            >
                {{ isSubmittingOrder ? 'Retrying...' : 'Retry' }}
            </button>
            <button type="button" class="ml-1 text-rose-500 hover:text-rose-700" @click="networkError = null">&times;</button>
        </div>

        <div class="grid h-full grid-cols-1 lg:grid-cols-10">
            <section class="flex h-full min-h-0 flex-col border-b border-slate-200 bg-white lg:col-span-7 lg:border-b-0 lg:border-r">
                <header class="flex items-center justify-between border-b border-slate-200 px-4 py-4 sm:px-6">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Exchange Rate</p>
                        <h1 class="mt-1 text-2xl font-bold text-slate-900">$1 = {{ formatKhrRate(effectiveExchangeRate) }} KHR</h1>
                    </div>
                    <button
                        type="button"
                        class="rounded-xl border border-slate-200 bg-white p-2.5 text-slate-500 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-700 active:scale-95"
                        @click="showSettings = true"
                        title="POS Settings"
                    >
                        <Settings class="h-5 w-5" />
                    </button>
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
                            class="group cursor-pointer overflow-hidden rounded-xl border border-slate-200 bg-white p-3 shadow-sm transition-all duration-200 transform hover:-translate-y-0.5 hover:bg-slate-50/60 hover:shadow-sm active:scale-[0.99]"
                            @click="addToCart(product)"
                        >
                            <div class="relative mb-3 aspect-[4/3] overflow-hidden rounded-lg bg-slate-100">
                                <img v-if="product.image_url" :src="product.image_url" :alt="product.name" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]" />
                                <div v-else class="flex h-full w-full items-center justify-center text-xs font-semibold uppercase tracking-wide text-slate-500">No Image</div>
                            </div>
                            <h2 class="line-clamp-2 text-base font-semibold text-slate-900">{{ product.name }}</h2>
                            <p class="mt-1.5 text-lg font-bold text-emerald-700">{{ formatUsd(product.base_price_usd) }}</p>
                            <p class="mt-2 text-xs font-medium text-slate-500">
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
                    <div v-if="isOffline" class="mt-2 flex items-center gap-2 rounded-lg border border-rose-300 bg-rose-100 px-3 py-2 text-xs font-semibold text-rose-800">
                        <span class="h-2 w-2 rounded-full bg-rose-600 animate-pulse"></span>
                        <span>Offline Mode - Checkout Disabled</span>
                    </div>
                </header>

                <div class="min-h-0 flex-1 overflow-y-auto px-4 py-4 sm:px-5">
                    <TransitionGroup name="cart" tag="div" class="space-y-3">
                        <article v-for="item in cart" :key="item.key" class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="text-sm font-semibold text-slate-900">{{ item.name }}</h3>
                                    <p v-if="item.selected_options.length" class="mt-1 text-xs text-slate-500">{{ formatCartOptions(item.selected_options) }}</p>
                                    <p class="mt-1 text-sm font-medium text-emerald-700">{{ formatUsd(itemSubtotalUsd(item)) }}</p>
                                </div>
                                <button
                                    type="button"
                                    class="rounded-full p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                    @click="removeItem(item.key)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </div>

                            <div class="mt-3 flex items-center gap-2">
                                <button
                                    type="button"
                                    class="flex h-8 w-8 items-center justify-center rounded-full border border-slate-300 bg-white text-base font-bold text-slate-700 transition hover:bg-slate-100"
                                    @click="decrementQuantity(item.key)"
                                >
                                    -
                                </button>
                                <span class="w-8 text-center text-sm font-semibold text-slate-900">{{ item.quantity }}</span>
                                <button
                                    type="button"
                                    class="flex h-8 w-8 items-center justify-center rounded-full border border-slate-300 bg-white text-base font-bold text-slate-700 transition hover:bg-slate-100"
                                    @click="incrementQuantity(item.key)"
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
                            <span class="font-semibold text-slate-900">{{ formatKhr(totalKhr) }}</span>
                        </div>
                        <p class="mt-3 text-sm font-semibold text-slate-900">Total: {{ formatUsd(totalUsd) }} / {{ formatKhr(totalKhr) }}</p>
                    </div>
                    <div v-if="isOffline && cart.length" class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-center text-xs font-medium text-rose-700">
                        Cannot checkout while offline. Reconnect to continue.
                    </div>
                    <button
                        type="button"
                        :disabled="cart.length === 0 || isOffline"
                        class="mt-4 w-full rounded-xl px-4 py-3 text-sm font-semibold text-white transition"
                        :class="
                            cart.length && !isOffline
                                ? 'bg-emerald-600 hover:bg-emerald-700'
                                : 'cursor-not-allowed bg-slate-300 opacity-80'
                        "
                        @click="openPaymentModal"
                    >
                        Proceed to Payment
                    </button>
                </footer>
            </aside>
        </div>

        <div v-if="activeProductForModifiers" class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/45 p-0 sm:items-center sm:p-6">
            <div class="flex h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-t-2xl bg-white sm:h-auto sm:max-h-[90vh] sm:rounded-2xl">
                <header class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-lg font-bold text-slate-900">{{ activeProductForModifiers.name }}</h2>
                    <p class="mt-1 text-sm text-slate-700">Choose drink options before adding to cart.</p>
                </header>

                <div class="min-h-0 flex-1 space-y-6 overflow-y-auto px-5 py-5">
                    <template v-for="(modifiers, group) in productModifierGroups" :key="group">
                        <section>
                            <h3 class="text-sm font-semibold text-slate-900">{{ group }}</h3>
                            <div v-if="singleChoiceGroupNames.has(group)" class="mt-3 grid grid-cols-2 gap-2">
                                <label
                                    v-for="modifier in modifiers"
                                    :key="modifier.id"
                                    class="flex cursor-pointer items-center justify-between rounded-lg border px-3 py-2 text-sm text-slate-900"
                                    :class="selectedSingleIds[group] === modifier.id ? 'border-emerald-400 bg-emerald-50' : 'border-slate-200 bg-white'"
                                >
                                    <span>{{ modifier.name }}</span>
                                    <span class="text-xs text-slate-700">{{ Number(modifier.price_adjustment_usd) ? `+${formatUsd(modifier.price_adjustment_usd)}` : '+$0.00' }}</span>
                                    <input v-model="selectedSingleIds[group]" class="sr-only" type="radio" :name="`modifier-${group}`" :value="modifier.id" />
                                </label>
                            </div>
                            <div v-else class="mt-3 space-y-2">
                                <label
                                    v-for="modifier in modifiers"
                                    :key="modifier.id"
                                    class="flex cursor-pointer items-center justify-between rounded-lg border px-3 py-2 text-sm text-slate-900"
                                    :class="selectedMultiIds[group]?.includes(modifier.id) ? 'border-emerald-400 bg-emerald-50' : 'border-slate-200 bg-white'"
                                >
                                    <span>{{ modifier.name }}</span>
                                    <span v-if="Number(modifier.price_adjustment_usd)" class="font-medium text-slate-700">+{{ formatUsd(modifier.price_adjustment_usd) }}</span>
                                    <input v-model="selectedMultiIds[group]" class="sr-only" type="checkbox" :value="modifier.id" />
                                </label>
                            </div>
                        </section>
                    </template>
                    <p v-if="!Object.keys(productModifierGroups).length" class="text-sm text-slate-500">No customization options available for this item.</p>
                </div>

                <footer class="border-t border-slate-200 bg-white p-4">
                    <div class="mb-3 flex items-center justify-between">
                        <span class="text-sm text-slate-800">This item total</span>
                        <span class="text-lg font-bold text-emerald-700">{{ formatUsd(modalItemTotalUsd) }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
                            @click="closeModifierModal"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            class="rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700"
                            @click="addCustomizedProductToCart"
                        >
                            Add to Cart
                        </button>
                    </div>
                </footer>
            </div>
        </div>

        <div v-if="showPaymentModal" class="fixed inset-0 z-[60] flex items-end justify-center bg-slate-950/45 p-0 sm:items-center sm:p-6">
            <div class="flex h-[88vh] w-full max-w-xl flex-col overflow-hidden rounded-t-2xl bg-white sm:h-auto sm:max-h-[90vh] sm:rounded-2xl">
                <header class="border-b border-slate-200 px-5 py-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Payment</p>
                    <h2 class="mt-1 text-xl font-bold text-slate-900">
                        Total Due: {{ formatUsd(totalUsd) }} / {{ formatKhr(totalKhr) }}
                    </h2>
                </header>

                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-5">
                    <section>
                        <h3 class="text-sm font-semibold text-slate-900">Payment Method</h3>
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                class="rounded-xl border px-4 py-3 text-sm font-semibold transition"
                                :class="paymentMethod === 'cash' ? 'border-emerald-500 bg-emerald-50 text-emerald-800' : 'border-slate-300 bg-white text-slate-800'"
                                @click="paymentMethod = 'cash'"
                            >
                                Cash
                            </button>
                            <button
                                type="button"
                                class="rounded-xl border px-4 py-3 text-sm font-semibold transition"
                                :class="paymentMethod === 'khqr' ? 'border-emerald-500 bg-emerald-50 text-emerald-800' : 'border-slate-300 bg-white text-slate-800'"
                                @click="paymentMethod = 'khqr'"
                            >
                                KHQR
                            </button>
                        </div>
                    </section>

                    <section v-if="paymentMethod === 'cash'" class="space-y-4">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="space-y-1">
                                <span class="text-xs font-semibold uppercase tracking-[0.14em] text-slate-600">Cash Received (USD)</span>
                                <input
                                    v-model="cashReceivedUsd"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 outline-none ring-emerald-300 focus:ring"
                                    placeholder="0.00"
                                />
                            </label>
                            <label class="space-y-1">
                                <span class="text-xs font-semibold uppercase tracking-[0.14em] text-slate-600">Cash Received (KHR)</span>
                                <input
                                    v-model="cashReceivedKhr"
                                    type="number"
                                    min="0"
                                    step="100"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 outline-none ring-emerald-300 focus:ring"
                                    placeholder="0"
                                />
                            </label>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-slate-600">Total Cash Received (USD)</span>
                                <span class="font-semibold text-slate-900">{{ formatUsd(totalCashReceivedInUsd) }}</span>
                            </div>
                            <div class="mt-2 flex items-center justify-between text-sm">
                                <span class="text-slate-600">Change Due (USD)</span>
                                <span class="font-semibold" :class="isCashCovered ? 'text-emerald-700' : 'text-rose-700'">
                                    {{ formatUsd(changeDueUsd) }}
                                </span>
                            </div>
                        </div>

                        <p v-if="!isCashCovered" class="text-xs font-medium text-rose-700">
                            Cash received is below total due. Add more USD or KHR to complete order.
                        </p>

                        <div v-if="changeDueUsd > 0" class="space-y-2 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                            <p class="text-sm font-semibold text-emerald-900">Change Options</p>
                            <p class="text-sm text-emerald-800">Option A (All USD): {{ formatUsd(changeDueUsd) }}</p>
                            <p class="text-sm text-emerald-800">Option B (All KHR): {{ formatKhr(roundedChangeKhr, { symbol: 'KHR' }) }}</p>
                            <p class="text-sm text-emerald-800">
                                Option C (Smart Split):
                                {{ formatUsd(smartSplitChange.usd) }} + {{ formatKhr(smartSplitChange.khr, { symbol: 'KHR' }) }}
                            </p>
                        </div>
                    </section>

                    <section v-else class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <div class="mx-auto max-w-sm rounded-2xl border-2 border-rose-700 bg-white p-4 shadow-sm">
                            <div class="rounded-xl border-2 border-sky-800 bg-white p-4">
                                <p class="text-center text-xs font-semibold uppercase tracking-[0.2em] text-sky-800">KHQR Payment</p>
                                <p class="mt-2 text-center text-lg font-bold text-slate-900">Cafe POS Demo</p>
                                <p class="mt-1 text-center text-xs text-slate-600">Order ID: {{ paymentReference }}</p>
                                <p class="mt-3 text-center text-3xl font-extrabold text-rose-700">{{ formatKhr(khqrAmountKhr) }}</p>
                                <p class="mt-2 text-center text-sm font-bold text-slate-900">Total Amount: {{ formatUsd(khqrAmountUsd) }} / {{ formatKhr(khqrAmountKhr) }}</p>

                                <div class="mt-4 flex justify-center">
                                    <div class="rounded-xl border border-slate-200 bg-white p-2">
                                        <QrcodeVue :value="khqrPayload" :size="170" level="M" render-as="svg" />
                                    </div>
                                </div>

                                <p class="mt-3 text-center text-[11px] text-slate-500">Mock EMVCo payload generated locally for development.</p>

                                <button
                                    type="button"
                                    class="mt-4 w-full rounded-lg px-3 py-2 text-sm font-semibold text-white transition"
                                    :class="isOffline ? 'cursor-not-allowed bg-slate-400' : 'bg-sky-700 hover:bg-sky-800'"
                                    :disabled="isSubmittingOrder || isOffline"
                                    @click="submitOrder('khqr')"
                                >
                                    <span v-if="isOffline">Offline - Unavailable</span>
                                    <span v-else>[Dev] Simulate Successful Scan</span>
                                </button>
                            </div>
                        </div>
                    </section>
                </div>

                <footer class="border-t border-slate-200 bg-white p-4">
                    <div v-if="isOffline" class="mb-3 rounded-lg bg-rose-50 px-3 py-2 text-center text-xs font-medium text-rose-700">
                        Cannot checkout while offline. Reconnect to continue.
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
                            @click="closePaymentModal"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            :disabled="!canCompleteOrder || isSubmittingOrder || isOffline"
                            class="rounded-xl px-4 py-3 text-sm font-semibold text-white transition"
                            :class="canCompleteOrder && !isSubmittingOrder && !isOffline ? 'bg-emerald-600 hover:bg-emerald-700' : 'cursor-not-allowed bg-slate-300 opacity-80'"
                            @click="submitOrder()"
                        >
                            <span v-if="isSubmittingOrder" class="inline-flex items-center gap-2">
                                <span class="h-4 w-4 animate-spin rounded-full border-2 border-white/70 border-t-transparent"></span>
                                Processing...
                            </span>
                            <span v-else-if="isOffline">Offline</span>
                            <span v-else>Complete Order</span>
                        </button>
                    </div>
                </footer>
            </div>
        </div>
        <Teleport to="body">
            <div v-if="showSettings" class="fixed inset-0 z-[70] flex justify-end">
                <div class="absolute inset-0 bg-black/30 backdrop-blur-sm" @click="showSettings = false" />
                <div class="relative flex h-full w-80 flex-col bg-white shadow-2xl">
                    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                        <h2 class="text-lg font-bold text-slate-900">POS Settings</h2>
                        <button
                            type="button"
                            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                            @click="showSettings = false"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    <div class="flex-1 space-y-6 overflow-y-auto px-5 py-5">
                        <section>
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-semibold text-slate-900">Enable Thermal Printing</p>
                                    <p class="mt-0.5 text-xs text-slate-500">Print 80mm receipts after checkout</p>
                                </div>
                                <button
                                    type="button"
                                    role="switch"
                                    :aria-checked="printEnabled"
                                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                                    :class="printEnabled ? 'bg-emerald-500' : 'bg-slate-300'"
                                    @click="togglePrint"
                                >
                                    <span
                                        class="inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                                        :class="printEnabled ? 'translate-x-5' : 'translate-x-0'"
                                    />
                                </button>
                            </div>
                            <p v-if="!printEnabled" class="mt-3 text-xs font-medium text-amber-600">
                                Printing disabled. Checkouts will be silent and instantaneous.
                            </p>
                        </section>
                        <hr class="border-t border-slate-200" />
                        <section>
                            <label class="text-sm font-semibold text-slate-900" for="exchange-rate-input">USD to KHR Exchange Rate</label>
                            <p class="mt-0.5 text-xs text-slate-500">Used for dual-currency totals and receipts</p>
                            <div class="mt-2 flex items-center gap-2">
                                <span class="text-sm font-bold text-slate-700">$1 =</span>
                                <input
                                    id="exchange-rate-input"
                                    v-model.number="exchangeRateInput"
                                    type="number"
                                    min="1000"
                                    max="10000"
                                    step="100"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-900 outline-none ring-emerald-300 focus:ring"
                                />
                                <span class="text-sm font-bold text-slate-700">៛</span>
                            </div>
                        </section>
                        <hr class="border-t border-slate-200" />
                        <section class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                            <p class="text-xs font-medium text-slate-600">
                                <span class="font-semibold">Current Rate:</span> $1 = {{ formatKhrRate(effectiveExchangeRate) }} KHR
                            </p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ formatUsd(1) }} = {{ formatKhr(effectiveExchangeRate) }}
                            </p>
                        </section>
                    </div>
                    <div class="border-t border-slate-200 px-5 py-3">
                        <p class="text-center text-xs text-slate-400">
                            Settings saved automatically
                        </p>
                    </div>
                </div>
            </div>
        </Teleport>

        <div id="print-receipt" class="hidden print:block w-[80mm] mx-auto" v-if="receiptData">
            <div class="receipt font-mono text-[11px] p-2 leading-relaxed text-black">
                <div class="text-center mb-2">
                    <h2 class="text-base font-black tracking-wider uppercase">Cafe POS</h2>
                    <p class="text-[10px] text-gray-700">Phnom Penh, Cambodia</p>
                    <p class="text-[10px] text-gray-700">
                        {{ new Date().toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }) }}
                    </p>
                    <p class="text-[9px] text-gray-500">ID: {{ receiptData.orderRef }}</p>
                </div>

                <div class="border-t border-dashed border-black my-2"></div>

                <p class="text-center text-lg font-black tracking-tight">
                    ✨ ORDER #{{ receiptData.dailyNumber || receiptData.orderRef }} ✨
                </p>

                <div class="border-t border-dashed border-black my-2"></div>

                <table class="w-full text-[11px]">
                    <thead>
                        <tr class="font-bold border-b border-black">
                            <th class="text-left py-1">Item</th>
                            <th class="text-right py-1">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(item, idx) in receiptData.items" :key="idx" class="border-b border-dashed border-gray-300">
                            <td class="py-1.5 align-top">
                                <span class="font-bold">{{ item.quantity }}x {{ item.name }}</span>
                                <span v-if="item.options.length" class="block text-[10px] text-gray-600 ml-1">
                                    {{ formatCartOptionsForReceipt(item.options) }}
                                </span>
                            </td>
                            <td class="py-1.5 text-right align-top font-semibold whitespace-nowrap">
                                {{ formatUsd(item.subtotal) }}
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="border-t border-dashed border-black my-2"></div>

                <div class="text-[12px] font-black">
                    <div class="flex justify-between items-center py-1">
                        <span>Total:</span>
                        <span class="text-right">{{ formatUsd(receiptData.totalUsd) }} / {{ formatKhr(receiptData.totalKhr) }}</span>
                    </div>
                </div>

                <div class="border-t border-dashed border-black my-2"></div>

                <p class="text-center text-[10px] text-gray-700 leading-snug">
                    សូមពិនិត្យមើលអេក្រង់រង់ចាំ នៅពេលភេសជ្ជៈរបស់អ្នករួចរាល់!
                </p>
                <p class="text-center text-[10px] text-gray-600 mt-1">
                    Rate: $1 = {{ formatKhrRate(receiptData.exchangeRate) }} KHR
                </p>
                <p class="text-center text-[10px] text-gray-600">
                    Payment: {{ receiptData.paymentMethod === 'cash' ? 'Cash' : 'KHQR' }}
                </p>
            </div>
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

<style>
@media screen {
    #print-receipt {
        display: none;
    }
}

@media print {
    body * {
        visibility: hidden;
    }
    #print-receipt,
    #print-receipt * {
        visibility: visible;
    }
    #print-receipt {
        position: fixed;
        inset: 0;
        display: flex;
        align-items: flex-start;
        justify-content: center;
        background: white;
        padding: 0.5in 0;
        z-index: 99999;
    }
    @page {
        margin: 0;
        size: 80mm auto;
    }
}

.receipt {
    font-family: 'Courier New', Courier, monospace;
    width: 72mm;
    color: #000;
}
</style>
