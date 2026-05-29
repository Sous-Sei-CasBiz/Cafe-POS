<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { Trash2 } from 'lucide-vue-next';
import QrcodeVue from 'qrcode.vue';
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
    key: string;
    product_id: number;
    name: string;
    base_price_usd: string;
    modifier_adjustment_usd: number;
    selected_options: string[];
    quantity: number;
}

interface ModalOption {
    key: string;
    label: string;
    priceAdjustmentUsd: number;
}

type PaymentMethod = 'cash' | 'khqr';

interface POSPageProps {
    flash?: {
        success?: string;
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
const page = usePage<POSPageProps>();
const paymentReference = ref('');

const sizeOptions: ModalOption[] = [
    { key: 'regular', label: 'Regular', priceAdjustmentUsd: 0 },
    { key: 'large', label: 'Large', priceAdjustmentUsd: 0.5 },
];

const sugarOptions: ModalOption[] = [
    { key: 'sugar_0', label: '0% Sugar', priceAdjustmentUsd: 0 },
    { key: 'sugar_20', label: '20% Sugar', priceAdjustmentUsd: 0 },
    { key: 'sugar_30', label: '30% Sugar', priceAdjustmentUsd: 0 },
    { key: 'sugar_50', label: '50% Sugar', priceAdjustmentUsd: 0 },
    { key: 'sugar_70', label: '70% Sugar', priceAdjustmentUsd: 0 },
    { key: 'sugar_100', label: '100% Sugar', priceAdjustmentUsd: 0 },
];

const iceOptions: ModalOption[] = [
    { key: 'ice_none', label: 'No Ice', priceAdjustmentUsd: 0 },
    { key: 'ice_less', label: 'Less Ice', priceAdjustmentUsd: 0 },
    { key: 'ice_normal', label: 'Normal Ice', priceAdjustmentUsd: 0 },
];

const addonOptions: ModalOption[] = [
    { key: 'addon_extra_shot', label: 'Extra Shot', priceAdjustmentUsd: 0.5 },
    { key: 'addon_coffee_jelly', label: 'Coffee Jelly', priceAdjustmentUsd: 0.3 },
];

const selectedSizeKey = ref<string>(sizeOptions[0].key);
const selectedSugarKey = ref<string>(sugarOptions[3].key);
const selectedIceKey = ref<string>(iceOptions[2].key);
const selectedAddonKeys = ref<string[]>([]);

const selectedSize = computed(() => sizeOptions.find((option) => option.key === selectedSizeKey.value) ?? sizeOptions[0]);
const selectedSugar = computed(() => sugarOptions.find((option) => option.key === selectedSugarKey.value) ?? sugarOptions[0]);
const selectedIce = computed(() => iceOptions.find((option) => option.key === selectedIceKey.value) ?? iceOptions[0]);
const selectedAddons = computed(() => addonOptions.filter((option) => selectedAddonKeys.value.includes(option.key)));

const resetModifierSelections = () => {
    selectedSizeKey.value = sizeOptions[0].key;
    selectedSugarKey.value = sugarOptions[3].key;
    selectedIceKey.value = iceOptions[2].key;
    selectedAddonKeys.value = [];
};

const openModifierModal = (product: Product) => {
    resetModifierSelections();
    activeProductForModifiers.value = product;
};

const closeModifierModal = () => {
    activeProductForModifiers.value = null;
};

const cartItemKeyFromSelections = (productId: number) => {
    const addonSegment = [...selectedAddonKeys.value].sort().join('-') || 'no-addon';
    return `${productId}_${selectedSizeKey.value}_${selectedSugarKey.value}_${selectedIceKey.value}_${addonSegment}`;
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
    if (!activeProductForModifiers.value) {
        return;
    }

    const product = activeProductForModifiers.value;
    const selectedOptions = [selectedSize.value.label, selectedSugar.value.label, selectedIce.value.label, ...selectedAddons.value.map((addon) => addon.label)];
    const adjustment = selectedSize.value.priceAdjustmentUsd + selectedSugar.value.priceAdjustmentUsd + selectedIce.value.priceAdjustmentUsd + selectedAddons.value.reduce((sum, addon) => sum + addon.priceAdjustmentUsd, 0);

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
const totalKhr = computed(() => Math.round(totalUsd.value * props.exchangeRate));
const parsedCashUsd = computed(() => {
    const value = Number(cashReceivedUsd.value || 0);
    return Number.isFinite(value) && value > 0 ? value : 0;
});
const parsedCashKhr = computed(() => {
    const value = Number(cashReceivedKhr.value || 0);
    return Number.isFinite(value) && value > 0 ? value : 0;
});
const totalCashReceivedInUsd = computed(() => parsedCashUsd.value + parsedCashKhr.value / props.exchangeRate);
const changeDueUsd = computed(() => totalCashReceivedInUsd.value - totalUsd.value);
const roundedChangeKhr = computed(() => {
    if (changeDueUsd.value <= 0) {
        return 0;
    }

    return Math.round((changeDueUsd.value * props.exchangeRate) / 100) * 100;
});
const smartSplitChange = computed(() => {
    if (changeDueUsd.value <= 0) {
        return { usd: 0, khr: 0 };
    }

    const usdWhole = Math.floor(changeDueUsd.value);
    const remainderUsd = changeDueUsd.value - usdWhole;
    const khr = Math.round((remainderUsd * props.exchangeRate) / 100) * 100;

    return { usd: usdWhole, khr };
});
const canCompleteOrder = computed(() => {
    if (paymentMethod.value === 'khqr') {
        return totalUsd.value > 0;
    }

    return changeDueUsd.value >= 0 && totalUsd.value > 0;
});
const khqrAmountKhr = computed(() => Math.max(totalKhr.value, 0));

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
    if (!activeProductForModifiers.value) {
        return 0;
    }

    return (
        Number(activeProductForModifiers.value.base_price_usd) +
        selectedSize.value.priceAdjustmentUsd +
        selectedSugar.value.priceAdjustmentUsd +
        selectedIce.value.priceAdjustmentUsd +
        selectedAddons.value.reduce((sum, addon) => sum + addon.priceAdjustmentUsd, 0)
    );
});

const formatUsd = (value: number | string) => `$${Number(value).toFixed(2)}`;
const formatKhrRate = (value: number) => new Intl.NumberFormat('en-US').format(value);
const formatKhr = (value: number) => `${formatKhrRate(value)} KHR`;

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

const submitOrder = (forcedPaymentMethod?: PaymentMethod) => {
    const effectivePaymentMethod = forcedPaymentMethod ?? paymentMethod.value;

    if ((!canCompleteOrder.value && !forcedPaymentMethod) || isSubmittingOrder.value || cart.value.length === 0) {
        return;
    }

    isSubmittingOrder.value = true;

    router.post(
        route('orders.store'),
        {
            total_usd: Number(totalUsd.value.toFixed(2)),
            total_khr: totalKhr.value,
            exchange_rate: props.exchangeRate,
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
            onSuccess: () => {
                cart.value = [];
                closePaymentModal();
                localSuccessMessage.value = page.props.flash?.success ?? 'Order Completed Successfully';
                setTimeout(() => {
                    localSuccessMessage.value = '';
                }, 2500);
            },
            onFinish: () => {
                isSubmittingOrder.value = false;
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
                        <article v-for="item in cart" :key="item.key" class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="text-sm font-semibold text-slate-900">{{ item.name }}</h3>
                                    <p v-if="item.selected_options.length" class="mt-1 text-xs text-slate-500">{{ item.selected_options.join(', ') }}</p>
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
                            <span class="font-semibold text-slate-900">{{ formatKhrRate(totalKhr) }} KHR</span>
                        </div>
                        <p class="mt-3 text-sm font-semibold text-slate-900">Total: {{ formatUsd(totalUsd) }} / {{ formatKhrRate(totalKhr) }} KHR</p>
                    </div>
                    <button
                        type="button"
                        :disabled="cart.length === 0"
                        class="mt-4 w-full rounded-xl px-4 py-3 text-sm font-semibold text-white transition"
                        :class="
                            cart.length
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
                    <section>
                        <h3 class="text-sm font-semibold text-slate-900">Size</h3>
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <label
                                v-for="option in sizeOptions"
                                :key="option.key"
                                class="flex cursor-pointer items-center justify-between rounded-lg border px-3 py-2 text-sm text-slate-900"
                                :class="selectedSizeKey === option.key ? 'border-emerald-400 bg-emerald-50' : 'border-slate-200 bg-white'"
                            >
                                <span>{{ option.label }}</span>
                                <span class="text-xs text-slate-700">{{ option.priceAdjustmentUsd ? `+${formatUsd(option.priceAdjustmentUsd)}` : '+$0.00' }}</span>
                                <input v-model="selectedSizeKey" class="sr-only" type="radio" name="size" :value="option.key" />
                            </label>
                        </div>
                    </section>

                    <section>
                        <h3 class="text-sm font-semibold text-slate-900">Sugar Level</h3>
                        <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
                            <label
                                v-for="option in sugarOptions"
                                :key="option.key"
                                class="flex cursor-pointer items-center justify-center rounded-lg border px-3 py-2 text-sm text-slate-900"
                                :class="selectedSugarKey === option.key ? 'border-emerald-400 bg-emerald-50' : 'border-slate-200 bg-white'"
                            >
                                {{ option.label }}
                                <input v-model="selectedSugarKey" class="sr-only" type="radio" name="sugar" :value="option.key" />
                            </label>
                        </div>
                    </section>

                    <section>
                        <h3 class="text-sm font-semibold text-slate-900">Ice Level</h3>
                        <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-3">
                            <label
                                v-for="option in iceOptions"
                                :key="option.key"
                                class="flex cursor-pointer items-center justify-center rounded-lg border px-3 py-2 text-sm text-slate-900"
                                :class="selectedIceKey === option.key ? 'border-emerald-400 bg-emerald-50' : 'border-slate-200 bg-white'"
                            >
                                {{ option.label }}
                                <input v-model="selectedIceKey" class="sr-only" type="radio" name="ice" :value="option.key" />
                            </label>
                        </div>
                    </section>

                    <section>
                        <h3 class="text-sm font-semibold text-slate-900">Add-ons</h3>
                        <div class="mt-3 space-y-2">
                            <label
                                v-for="option in addonOptions"
                                :key="option.key"
                                class="flex cursor-pointer items-center justify-between rounded-lg border px-3 py-2 text-sm text-slate-900"
                                :class="selectedAddonKeys.includes(option.key) ? 'border-emerald-400 bg-emerald-50' : 'border-slate-200 bg-white'"
                            >
                                <span>{{ option.label }}</span>
                                <span class="font-medium text-slate-700">+{{ formatUsd(option.priceAdjustmentUsd) }}</span>
                                <input v-model="selectedAddonKeys" class="sr-only" type="checkbox" :value="option.key" />
                            </label>
                        </div>
                    </section>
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
                                <span class="font-semibold" :class="changeDueUsd >= 0 ? 'text-emerald-700' : 'text-rose-700'">
                                    {{ formatUsd(changeDueUsd) }}
                                </span>
                            </div>
                        </div>

                        <div v-if="changeDueUsd > 0" class="space-y-2 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                            <p class="text-sm font-semibold text-emerald-900">Change Options</p>
                            <p class="text-sm text-emerald-800">Option A (All USD): {{ formatUsd(changeDueUsd) }}</p>
                            <p class="text-sm text-emerald-800">Option B (All KHR): {{ formatKhr(roundedChangeKhr) }}</p>
                            <p class="text-sm text-emerald-800">
                                Option C (Smart Split):
                                {{ formatUsd(smartSplitChange.usd) }} + {{ formatKhr(smartSplitChange.khr) }}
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

                                <div class="mt-4 flex justify-center">
                                    <div class="rounded-xl border border-slate-200 bg-white p-2">
                                        <QrcodeVue :value="khqrPayload" :size="170" level="M" render-as="svg" />
                                    </div>
                                </div>

                                <p class="mt-3 text-center text-[11px] text-slate-500">Mock EMVCo payload generated locally for development.</p>

                                <button
                                    type="button"
                                    class="mt-4 w-full rounded-lg bg-sky-700 px-3 py-2 text-sm font-semibold text-white transition hover:bg-sky-800"
                                    :disabled="isSubmittingOrder"
                                    @click="submitOrder('khqr')"
                                >
                                    [Dev] Simulate Successful Scan
                                </button>
                            </div>
                        </div>
                    </section>
                </div>

                <footer class="border-t border-slate-200 bg-white p-4">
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
                            :disabled="!canCompleteOrder || isSubmittingOrder"
                            class="rounded-xl px-4 py-3 text-sm font-semibold text-white transition"
                            :class="canCompleteOrder && !isSubmittingOrder ? 'bg-emerald-600 hover:bg-emerald-700' : 'cursor-not-allowed bg-slate-300 opacity-80'"
                            @click="submitOrder"
                        >
                            <span v-if="isSubmittingOrder" class="inline-flex items-center gap-2">
                                <span class="h-4 w-4 animate-spin rounded-full border-2 border-white/70 border-t-transparent"></span>
                                Processing...
                            </span>
                            <span v-else>Complete Order</span>
                        </button>
                    </div>
                </footer>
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
