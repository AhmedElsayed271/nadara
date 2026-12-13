<template>
    <StorefrontLayout>
        <div class="container-page pt-6">
            <!-- Breadcrumb -->
            <nav class="mb-4 flex flex-wrap items-center gap-1.5 text-[12px] font-semibold text-gray-400">
                <Link :href="url.home" class="transition hover:text-primary-600">{{ t('catalog.home') }}</Link>
                <Icon name="chevron-left" :size="13" class="rtl:rotate-180" />
                <template v-if="category">
                    <Link :href="url.catalog" class="transition hover:text-primary-600">{{ t('catalog.title') }}</Link>
                    <Icon name="chevron-left" :size="13" class="rtl:rotate-180" />
                    <span class="text-ink">{{ category.name }}</span>
                </template>
                <template v-else-if="vendor">
                    <Link :href="url.catalog" class="transition hover:text-primary-600">{{ t('catalog.title') }}</Link>
                    <Icon name="chevron-left" :size="13" class="rtl:rotate-180" />
                    <span class="text-ink">{{ vendor.name }}</span>
                </template>
                <span v-else class="text-ink">{{ heading }}</span>
            </nav>

            <!-- Vendor banner -->
            <div v-if="vendor" class="mb-6 overflow-hidden rounded-2xl border border-line bg-white shadow-card">
                <div class="h-24 bg-gradient-to-br from-indigo-600 via-indigo-800 to-slate-900"></div>
                <div class="flex flex-col gap-3 px-5 pb-5 sm:flex-row sm:items-end">
                    <span class="-mt-9 grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-2xl border-4 border-white bg-primary-600 text-xl font-black text-white shadow-card">
                        <img v-if="vendor.logo" :src="vendor.logo" :alt="vendor.name" class="h-full w-full object-cover" />
                        <template v-else>{{ vendor.initials }}</template>
                    </span>
                    <div class="flex-1 pb-1">
                        <h1 class="text-xl font-black text-ink">{{ heading }}</h1>
                        <p v-if="vendor.description" class="mt-1 max-w-2xl text-[12.5px] text-muted">{{ vendor.description }}</p>
                    </div>
                    <span class="badge-primary self-start sm:self-auto">
                        {{ t('common.products', { count: vendor.products_count }) }}
                    </span>
                </div>
            </div>

            <div v-else class="mb-6">
                <h1 class="text-2xl font-black tracking-tight text-ink sm:text-3xl">{{ heading }}</h1>
                <p v-if="subheading" class="mt-1 text-[13px] text-muted">{{ subheading }}</p>
            </div>

            <div class="flex gap-6">
                <!-- Filters -->
                <aside
                    class="fixed inset-0 z-[70] overflow-y-auto bg-white p-5 lg:static lg:z-auto lg:block lg:w-64 lg:shrink-0 lg:overflow-visible lg:bg-transparent lg:p-0"
                    :class="filtersOpen ? 'block' : 'hidden'"
                >
                    <div class="mb-4 flex items-center justify-between lg:hidden">
                        <b class="text-base font-extrabold">{{ t('search.filters') }}</b>
                        <button type="button" class="grid h-9 w-9 place-items-center rounded-lg text-gray-500 hover:bg-gray-100" @click="filtersOpen = false">
                            <Icon name="x" :size="20" />
                        </button>
                    </div>

                    <div class="space-y-4 lg:sticky lg:top-24">
                        <div class="card p-4">
                            <h3 class="mb-3 flex items-center gap-2 text-[13px] font-extrabold text-ink">
                                <Icon name="filter" :size="16" class="text-primary-600" />
                                {{ t('search.filters') }}
                            </h3>

                            <div class="space-y-4">
                                <div>
                                    <label class="label">{{ t('search.category') }}</label>
                                    <select v-model="form.category" class="input !py-2">
                                        <option value="">{{ t('nav.all_categories') }}</option>
                                        <option v-for="item in categories" :key="item.id" :value="item.slug">
                                            {{ item.name }} ({{ item.products_count }})
                                        </option>
                                    </select>
                                </div>

                                <div v-if="!vendor">
                                    <label class="label">{{ t('search.vendor') }}</label>
                                    <select v-model="form.vendor" class="input !py-2">
                                        <option value="">{{ t('common.vendors') }}</option>
                                        <option v-for="item in vendors" :key="item.id" :value="item.slug">{{ item.name }}</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="label">{{ t('search.price_range') }}</label>
                                    <div class="flex items-center gap-2">
                                        <input v-model.number="form.min_price" type="number" :min="priceBounds.min" :max="priceBounds.max" :placeholder="t('search.min')" class="input !py-2" />
                                        <span class="text-gray-300">—</span>
                                        <input v-model.number="form.max_price" type="number" :min="priceBounds.min" :max="priceBounds.max" :placeholder="t('search.max')" class="input !py-2" />
                                    </div>
                                    <p class="mt-1.5 text-[10.5px] font-semibold text-gray-400">
                                        <span dir="ltr">{{ formatPrice(priceBounds.min, store.currency_symbol) }} — {{ formatPrice(priceBounds.max, store.currency_symbol) }}</span>
                                    </p>
                                </div>

                                <label class="flex cursor-pointer items-center gap-2.5 text-[12.5px] font-semibold text-gray-600">
                                    <input v-model="form.in_stock" type="checkbox" class="h-4 w-4 rounded border-line text-primary-600 focus:ring-primary-300" />
                                    {{ t('search.in_stock_only') }}
                                </label>

                                <label class="flex cursor-pointer items-center gap-2.5 text-[12.5px] font-semibold text-gray-600">
                                    <input v-model="form.on_sale" type="checkbox" class="h-4 w-4 rounded border-line text-primary-600 focus:ring-primary-300" />
                                    {{ t('search.on_sale_only') }}
                                </label>
                            </div>

                            <div class="mt-4 space-y-2">
                                <button type="button" class="btn-primary w-full !py-2.5" @click="applyFilters">
                                    {{ t('search.apply') }}
                                </button>
                                <button type="button" class="btn-ghost w-full !py-2" @click="resetFilters">
                                    {{ t('search.reset') }}
                                </button>
                            </div>
                        </div>

                        <div v-if="categories.length" class="card hidden p-4 lg:block">
                            <h3 class="mb-2.5 text-[13px] font-extrabold text-ink">{{ t('common.categories') }}</h3>
                            <ul class="space-y-0.5">
                                <li v-for="item in categories.slice(0, 8)" :key="item.id">
                                    <Link
                                        :href="url.category(item.slug)"
                                        class="flex items-center justify-between rounded-lg px-2.5 py-1.5 text-[12.5px] font-semibold transition"
                                        :class="filters.category === item.slug ? 'bg-primary-50 text-primary-700' : 'text-gray-600 hover:bg-gray-50'"
                                    >
                                        {{ item.name }}
                                        <span class="text-[10.5px] text-gray-400">{{ item.products_count }}</span>
                                    </Link>
                                </li>
                            </ul>
                        </div>
                    </div>
                </aside>

                <!-- Products -->
                <div class="min-w-0 flex-1">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-white px-3.5 py-2.5 shadow-card">
                        <div class="flex items-center gap-2">
                            <button type="button" class="btn-secondary !px-3 !py-2 lg:hidden" @click="filtersOpen = true">
                                <Icon name="sliders" :size="16" />
                                {{ t('search.filters') }}
                            </button>
                            <p v-if="products.total" class="text-[12px] font-semibold text-muted">
                                {{ t('catalog.showing', { from: products.from, to: products.to, total: products.total }) }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="hidden text-[11.5px] font-semibold text-gray-400 sm:inline">{{ t('search.sort') }}:</span>
                            <select v-model="form.sort" class="input !w-auto !py-1.5 !text-[12px]" @change="applyFilters">
                                <option value="latest">{{ t('search.sort_latest') }}</option>
                                <option value="price_low">{{ t('search.sort_price_low') }}</option>
                                <option value="price_high">{{ t('search.sort_price_high') }}</option>
                                <option value="rating">{{ t('search.sort_rating') }}</option>
                                <option value="discount">{{ t('search.sort_discount') }}</option>
                            </select>
                        </div>
                    </div>

                    <div v-if="products.data.length" class="grid grid-cols-2 gap-3.5 sm:grid-cols-3 sm:gap-4">
                        <ProductCard v-for="product in products.data" :key="product.id" :product="product" />
                    </div>

                    <EmptyState
                        v-else
                        icon="search"
                        :title="t('common.no_results')"
                        :description="t('search.empty')"
                    >
                        <button type="button" class="btn-primary" @click="resetFilters">{{ t('search.reset') }}</button>
                    </EmptyState>

                    <div v-if="products.last_page > 1" class="mt-6">
                        <Pagination :paginator="products" />
                    </div>
                </div>
            </div>
        </div>
    </StorefrontLayout>
</template>

<script setup>
import { reactive, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import StorefrontLayout from '../../Layouts/StorefrontLayout.vue';
import ProductCard from '../../Components/ProductCard.vue';
import Pagination from '../../Components/Pagination.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Icon from '../../Components/Icon.vue';
import { formatPrice, useStore } from '../../lib/store';

const props = defineProps({
    products: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    priceBounds: { type: Object, default: () => ({ min: 0, max: 1000 }) },
    categories: { type: Array, default: () => [] },
    vendors: { type: Array, default: () => [] },
    heading: { type: String, default: '' },
    subheading: { type: String, default: null },
    vendor: { type: Object, default: null },
    category: { type: Object, default: null },
    routeName: { type: String, default: 'storefront.catalog.index' },
});

const { t, url, store } = useStore();

const filtersOpen = ref(false);

const form = reactive({
    category: props.filters.category || (props.category?.slug ?? ''),
    vendor: props.filters.vendor || (props.vendor?.slug ?? ''),
    min_price: props.filters.min_price || '',
    max_price: props.filters.max_price || '',
    in_stock: Boolean(props.filters.in_stock),
    on_sale: Boolean(props.filters.on_sale),
    sort: props.filters.sort || 'latest',
    q: props.filters.q || '',
});

watch(
    () => props.filters,
    (value) => {
        form.category = value.category || form.category;
        form.vendor = value.vendor || form.vendor;
        form.min_price = value.min_price || '';
        form.max_price = value.max_price || '';
        form.in_stock = Boolean(value.in_stock);
        form.on_sale = Boolean(value.on_sale);
        form.sort = value.sort || 'latest';
        form.q = value.q || '';
    },
    { deep: true }
);

function activePath() {
    return window.location.pathname;
}

function applyFilters() {
    const params = {};

    Object.entries(form).forEach(([key, value]) => {
        if (value === '' || value === null || value === undefined || value === false) return;
        params[key] = value;
    });

    router.get(activePath(), params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });

    filtersOpen.value = false;
}

function resetFilters() {
    form.category = props.category?.slug ?? '';
    form.vendor = props.vendor?.slug ?? '';
    form.min_price = '';
    form.max_price = '';
    form.in_stock = false;
    form.on_sale = false;
    form.sort = 'latest';
    form.q = '';

    applyFilters();
}
</script>
