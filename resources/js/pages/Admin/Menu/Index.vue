<script setup lang="ts">
import { computed, ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Trash2 } from 'lucide-vue-next';
import { formatUsd } from '@/lib/format';

interface Modifier {
    id: number;
    group_name: string;
    name: string;
    price_adjustment_usd: string;
}

interface Product {
    id: number;
    name: string;
    category_id: number;
    base_price_usd: string;
    description: string | null;
    image_url: string;
    is_active: boolean;
    modifiers: Modifier[];
}

interface ProductFormData {
    name: string;
    category_id: number | '';
    base_price_usd: string;
    description: string;
    image: File | null;
    modifier_ids: number[];
    _method?: 'put';
}

interface Category {
    id: number;
    name: string;
    sort_order: number;
    products: Product[];
}

interface AllCategory {
    id: number;
    name: string;
}

interface AllModifier {
    id: number;
    group_name: string;
    name: string;
    price_adjustment_usd: string;
}

const props = defineProps<{
    categories: Category[];
    allCategories: AllCategory[];
    allModifiers: AllModifier[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Menu Catalog',
        href: '/admin/menu',
    },
];

const showAddModal = ref(false);
const isEditMode = ref(false);
const selectedProductId = ref<number | null>(null);
const togglingProductId = ref<number | null>(null);
const deletingProductId = ref<number | null>(null);
const previewImage = ref<string | null>(null);
const fileInputKey = ref(0);

const blankDefaults: ProductFormData = {
    name: '',
    category_id: props.allCategories[0]?.id ?? '',
    base_price_usd: '',
    description: '',
    image: null,
    modifier_ids: [] as number[],
};

const form = useForm<ProductFormData>({ ...blankDefaults });

const groupedModifiers = computed(() => {
    const groups: Record<string, AllModifier[]> = {};
    for (const m of props.allModifiers) {
        if (!groups[m.group_name]) groups[m.group_name] = [];
        groups[m.group_name].push(m);
    }
    return groups;
});

const tableProducts = computed(() => {
    return props.categories.flatMap((category) => category.products.map((product) => ({ ...product, category_name: category.name })));
});

const resetFormState = (values: ProductFormData = blankDefaults) => {
    form.defaults({ ...values });
    form.reset();
    form.clearErrors();
    previewImage.value = null;
    fileInputKey.value += 1;
};

const submitProduct = () => {
    if (isEditMode.value && selectedProductId.value !== null) {
        form
            .transform((data) => ({
                ...data,
                _method: 'put',
            }))
            .post(route('admin.menu.products.update', selectedProductId.value), {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    closeModal();
                },
            });
    } else {
        form
            .transform((data) => data)
            .post(route('admin.menu.products.store'), {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    closeModal();
                },
            });
    }
};

const closeModal = () => {
    showAddModal.value = false;
    isEditMode.value = false;
    selectedProductId.value = null;
    resetFormState();
};

const openAddModal = () => {
    isEditMode.value = false;
    selectedProductId.value = null;
    resetFormState();
    showAddModal.value = true;
};

const openEditModal = (product: Product) => {
    isEditMode.value = true;
    selectedProductId.value = product.id;
    resetFormState({
        name: product.name,
        category_id: product.category_id,
        base_price_usd: product.base_price_usd,
        description: product.description ?? '',
        image: null,
        modifier_ids: product.modifiers.map((m) => m.id),
    });
    previewImage.value = product.image_url;
    showAddModal.value = true;
};

const handleImageUpload = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;

    form.image = file;

    if (!file) {
        previewImage.value = isEditMode.value
            ? (tableProducts.value.find((product) => product.id === selectedProductId.value)?.image_url ?? null)
            : null;
        return;
    }

    const reader = new FileReader();
    reader.onload = (loadEvent) => {
        previewImage.value = loadEvent.target?.result as string;
    };
    reader.readAsDataURL(file);
};

const toggleStatus = (product: Product) => {
    if (togglingProductId.value) return;
    togglingProductId.value = product.id;

    router.patch(route('admin.menu.products.toggle-status', product.id), undefined, {
        preserveScroll: true,
        onFinish: () => {
            togglingProductId.value = null;
        },
    });
};

const deleteProduct = (product: Product) => {
    if (!window.confirm(`Delete "${product.name}" from the menu? Historical orders will be preserved.`)) {
        return;
    }

    deletingProductId.value = product.id;

    router.delete(route('admin.menu.products.destroy', product.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingProductId.value = null;
        },
    });
};

</script>

<template>
    <Head title="Menu Catalog" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="min-h-full bg-gradient-to-br from-slate-50 via-white to-emerald-50 p-4 md:p-6">
            <div class="mx-auto max-w-7xl space-y-6">
                <header class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700">Admin</p>
                        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Menu Catalog</h1>
                        <p class="mt-2 text-sm text-slate-600">Compact operational datatable with pricing, status, and modifiers.</p>
                    </div>
                    <button type="button" class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700" @click="openAddModal">
                        + Add New Product
                    </button>
                </header>

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Image</th>
                                    <th class="px-4 py-3">Product</th>
                                    <th class="px-4 py-3">Category</th>
                                    <th class="px-4 py-3">Modifiers</th>
                                    <th class="px-4 py-3 text-right">Price</th>
                                    <th class="px-4 py-3 text-center">Status</th>
                                    <th class="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="product in tableProducts" :key="product.id" class="border-t border-slate-100 align-top">
                                    <td class="px-4 py-3">
                                        <div class="h-12 w-12 overflow-hidden rounded-md bg-slate-100 shadow-sm">
                                            <img :src="product.image_url" :alt="product.name" class="h-12 w-12 object-cover rounded-md bg-slate-100 shadow-sm" />
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ product.name }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">{{ product.description || 'No description' }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-slate-700">{{ product.category_name }}</td>
                                    <td class="px-4 py-3">
                                        <div v-if="product.modifiers.length" class="flex max-w-sm flex-wrap gap-1.5">
                                            <span v-for="modifier in product.modifiers" :key="modifier.id" class="rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-700">
                                                {{ modifier.group_name }}: {{ modifier.name }}
                                            </span>
                                        </div>
                                        <span v-else class="text-xs text-slate-500">No modifiers</span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-amber-700">{{ formatUsd(product.base_price_usd) }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold" :class="product.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700'">
                                            {{ product.is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-end gap-2">
                                            <button
                                                type="button"
                                                class="rounded-lg p-1.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700"
                                                @click="openEditModal(product)"
                                            >
                                                <Pencil class="h-4 w-4" />
                                            </button>
                                            <button
                                                type="button"
                                                :disabled="deletingProductId === product.id"
                                                class="rounded-lg p-1.5 text-slate-500 transition hover:bg-rose-50 hover:text-rose-700 disabled:cursor-not-allowed disabled:opacity-50"
                                                @click="deleteProduct(product)"
                                            >
                                                <Trash2 class="h-4 w-4" />
                                            </button>
                                            <button
                                                type="button"
                                                :disabled="togglingProductId === product.id"
                                                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent transition-colors focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2"
                                                :class="product.is_active ? 'bg-emerald-500' : 'bg-slate-300'"
                                                @click="toggleStatus(product)"
                                            >
                                                <span class="inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition" :class="product.is_active ? 'translate-x-5' : 'translate-x-0.5'"></span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="!tableProducts.length">
                                    <td colspan="7" class="px-4 py-10 text-center text-slate-500">No products found.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>

    <div v-if="showAddModal" class="fixed inset-0 z-[70] flex items-end justify-center bg-slate-950/45 p-0 sm:items-center sm:p-6">
        <div class="flex w-full max-w-6xl flex-col overflow-hidden rounded-t-2xl bg-white sm:rounded-2xl">
            <header class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-lg font-bold text-slate-900">{{ isEditMode ? 'Edit Product' : 'Add New Product' }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ isEditMode ? 'Update the details for this menu item.' : 'Fill in the details below to create a new menu item.' }}</p>
            </header>

            <form @submit.prevent="submitProduct" class="space-y-5 px-5 py-5">
                <label class="space-y-1">
                    <span class="text-sm font-medium text-slate-900">Product Image / Thumbnail</span>
                    <div class="flex gap-4">
                        <div class="flex-1 space-y-2">
                            <input 
                                :key="fileInputKey"
                                type="file" 
                                accept="image/jpeg,image/png,image/jpg,image/webp" 
                                @change="handleImageUpload"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 outline-none ring-emerald-300 focus:ring cursor-pointer file:mr-2 file:py-1 file:px-3 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100"
                            />
                            <p class="text-xs text-slate-500">Max 2MB • JPEG, PNG, or WebP</p>
                        </div>
                        <div v-if="previewImage" class="flex-shrink-0">
                            <img :src="previewImage" alt="Preview" class="h-24 w-24 rounded-lg object-cover border border-slate-200 shadow-sm" />
                        </div>
                    </div>
                    <p v-if="form.errors.image" class="text-xs font-medium text-rose-600">{{ form.errors.image }}</p>
                </label>

                <label class="space-y-1">
                    <span class="text-sm font-medium text-slate-900">Product Name</span>
                    <input v-model="form.name" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 outline-none ring-emerald-300 focus:ring" />
                    <p v-if="form.errors.name" class="text-xs font-medium text-rose-600">{{ form.errors.name }}</p>
                </label>

                <label class="space-y-1">
                    <span class="text-sm font-medium text-slate-900">Category</span>
                    <select v-model="form.category_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 outline-none ring-emerald-300 focus:ring">
                        <option v-for="cat in allCategories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                    </select>
                    <p v-if="form.errors.category_id" class="text-xs font-medium text-rose-600">{{ form.errors.category_id }}</p>
                </label>

                <label class="space-y-1">
                    <span class="text-sm font-medium text-slate-900">Base Price (USD)</span>
                    <input v-model="form.base_price_usd" type="number" min="0" step="0.01" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 outline-none ring-emerald-300 focus:ring" />
                    <p v-if="form.errors.base_price_usd" class="text-xs font-medium text-rose-600">{{ form.errors.base_price_usd }}</p>
                </label>

                <label class="space-y-1">
                    <span class="text-sm font-medium text-slate-900">Description</span>
                    <textarea v-model="form.description" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 outline-none ring-emerald-300 focus:ring" rows="2"></textarea>
                    <p v-if="form.errors.description" class="text-xs font-medium text-rose-600">{{ form.errors.description }}</p>
                </label>

                <fieldset class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                    <legend class="text-sm font-semibold text-slate-900">Allowed Modifiers / Customizations</legend>
                    <template v-for="(modifiers, group) in groupedModifiers" :key="group">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ group }}</p>
                        <div class="flex flex-wrap gap-3">
                            <label
                                v-for="modifier in modifiers"
                                :key="modifier.id"
                                class="flex cursor-pointer items-center gap-2 rounded-lg border bg-white px-3 py-2 text-sm transition hover:border-emerald-300"
                                :class="{ 'border-emerald-500 bg-emerald-50': form.modifier_ids.includes(modifier.id) }"
                            >
                                <input type="checkbox" :value="modifier.id" v-model="form.modifier_ids" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-400" />
                                <div>
                                    <span class="text-slate-900">{{ modifier.name }}</span>
                                    <span v-if="Number(modifier.price_adjustment_usd)" class="ml-1 text-xs text-amber-700">+${{ Number(modifier.price_adjustment_usd).toFixed(2) }}</span>
                                </div>
                            </label>
                        </div>
                    </template>
                    <p v-if="!props.allModifiers.length" class="text-xs text-slate-500">No modifiers available.</p>
                </fieldset>

                <div class="grid grid-cols-2 gap-2 pt-2">
                    <button
                        type="button"
                        class="rounded-xl border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
                        @click="closeModal"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-xl px-4 py-3 text-sm font-semibold text-white transition"
                        :class="form.processing ? 'cursor-not-allowed bg-slate-400' : 'bg-emerald-600 hover:bg-emerald-700'"
                    >
                        {{ form.processing ? 'Saving...' : (isEditMode ? 'Update Product' : 'Save Product') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
