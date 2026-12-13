<template>
    <StorefrontLayout>
        <!-- ================= HERO ================= -->
        <section class="container-page pt-6">
            <div class="surface-gradient relative overflow-hidden rounded-[26px] border border-line px-5 py-8 sm:px-8 lg:px-12 lg:py-12">
                <div class="pointer-events-none absolute -start-24 -top-24 h-72 w-72 rounded-full bg-primary-200/40 blur-3xl"></div>
                <div class="pointer-events-none absolute -end-16 bottom-0 h-72 w-72 rounded-full bg-amber-200/40 blur-3xl"></div>

                <div class="relative grid items-center gap-10 lg:grid-cols-[1.05fr_.95fr]">
                    <div>
                        <span class="inline-flex items-center gap-2 rounded-full border border-primary-200 bg-white/80 px-3.5 py-1.5 text-[11.5px] font-bold text-primary-700 shadow-sm">
                            <Icon name="sparkles" :size="14" class="text-accent" />
                            {{ t('home.hero_eyebrow') }}
                        </span>

                        <h1 class="mt-5 text-[34px] font-black leading-[1.18] tracking-tight text-ink sm:text-[44px] lg:text-[52px]">
                            {{ heroTitle.lead }}
                            <span class="relative inline-block text-primary-600">
                                {{ heroTitle.accent }}
                                <svg class="absolute -bottom-1 start-0 w-full text-accent/70" height="9" viewBox="0 0 200 9" fill="none" preserveAspectRatio="none">
                                    <path d="M2 7C40 2 120 1 198 5" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                </svg>
                            </span>
                        </h1>

                        <p class="mt-4 max-w-md text-[14.5px] leading-relaxed text-muted">
                            {{ t('home.hero_subtitle') }}
                        </p>

                        <div class="mt-7 flex flex-wrap items-center gap-3">
                            <Link :href="url.catalog" class="btn-primary !px-6 !py-3">
                                <Icon name="bag" :size="18" />
                                {{ t('home.hero_cta') }}
                            </Link>
                            <Link :href="url.deals" class="btn-secondary !px-6 !py-3">
                                <Icon name="gift" :size="18" class="text-accent" />
                                {{ t('home.hero_secondary') }}
                            </Link>
                        </div>

                        <div class="mt-7 flex flex-wrap items-center gap-x-6 gap-y-2.5">
                            <span v-for="trust in heroTrust" :key="trust.key" class="flex items-center gap-1.5 text-[12.5px] font-semibold text-gray-600">
                                <Icon :name="trust.icon" :size="16" class="text-success" />
                                {{ t('home.' + trust.key) }}
                            </span>
                        </div>
                    </div>

                    <div class="relative mx-auto w-full max-w-md lg:max-w-none">
                        <div class="relative aspect-[1/.92] overflow-hidden rounded-[24px] bg-gradient-to-br from-indigo-500 to-indigo-900 shadow-float">
                            <Link v-if="heroProduct" :href="url.product(heroProduct.slug)" class="absolute inset-0">
                                <img
                                    v-if="heroProduct.image && !heroBroken"
                                    :src="heroProduct.image"
                                    :alt="heroProduct.title"
                                    class="h-full w-full object-cover"
                                    @error="heroBroken = true"
                                />
                                <div v-else class="flex h-full w-full flex-col items-center justify-center gap-3 text-white/90">
                                    <Icon name="package" :size="80" />
                                    <span class="text-sm font-bold">{{ heroProduct.title }}</span>
                                </div>
                            </Link>
                            <div v-else class="flex h-full w-full flex-col items-center justify-center gap-3 text-white/90">
                                <Icon name="package" :size="80" />
                            </div>
                        </div>

                        <div v-if="heroProduct?.discount_percent > 0" class="absolute -start-3 top-5 flex items-center gap-2.5 rounded-2xl border border-line bg-white/95 px-3.5 py-2.5 shadow-float backdrop-blur sm:-start-6">
                            <span class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-br from-orange-500 to-red-500 text-[13px] font-black text-white">
                                -{{ heroProduct.discount_percent }}%
                            </span>
                            <span class="flex flex-col leading-tight">
                                <small class="text-[10px] font-semibold text-gray-400">{{ t('common.deals') }}</small>
                                <b class="text-[12.5px] font-extrabold text-ink">{{ t('home.deals_title') }}</b>
                            </span>
                        </div>

                        <div v-if="heroProduct" class="absolute -end-2 bottom-24 flex items-center gap-2.5 rounded-2xl border border-line bg-white/95 px-3.5 py-2.5 shadow-float backdrop-blur sm:-end-5">
                            <span class="grid h-10 w-10 place-items-center rounded-xl bg-amber-50 text-amber-500">
                                <Icon name="star" :size="20" filled />
                            </span>
                            <span class="flex flex-col leading-tight">
                                <b class="text-[15px] font-black text-ink">{{ Number(heroProduct.rating || 0).toFixed(1) }}</b>
                                <small class="text-[10px] font-semibold text-gray-400">{{ t('common.reviews', { count: heroProduct.reviews_count }) }}</small>
                            </span>
                        </div>

                        <div v-if="heroProduct" class="absolute -bottom-3 start-1/2 w-[88%] -translate-x-1/2 rtl:translate-x-1/2">
                            <Link :href="url.product(heroProduct.slug)" class="flex items-center gap-3 rounded-2xl border border-line bg-white/95 p-2.5 shadow-float backdrop-blur">
                                <span class="grid h-11 w-11 shrink-0 place-items-center overflow-hidden rounded-xl bg-primary-50 text-primary-600">
                                    <img v-if="heroProduct.image && !heroBroken" :src="heroProduct.image" :alt="heroProduct.title" class="h-full w-full object-cover" />
                                    <Icon v-else name="package" :size="20" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <b class="block truncate text-[12px] font-bold text-ink">{{ heroProduct.title }}</b>
                                    <span class="price text-[13px] text-primary-600">{{ formatPrice(heroProduct.price, store.currency_symbol) }}</span>
                                </span>
                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-primary-600 text-white">
                                    <Icon name="arrow-right" :size="16" class="rtl:rotate-180" />
                                </span>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Trust strip -->
            <div class="mt-5 grid overflow-hidden rounded-2xl border border-line bg-white shadow-card sm:grid-cols-2 lg:grid-cols-4">
                <div
                    v-for="(trust, index) in trustStrip"
                    :key="trust.key"
                    class="flex items-center gap-3.5 px-5 py-4"
                    :class="index > 0 ? 'border-t border-line sm:border-t-0 lg:border-s' : ''"
                >
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary-600">
                        <Icon :name="trust.icon" :size="21" />
                    </span>
                    <span class="flex flex-col leading-tight">
                        <b class="text-[13px] font-extrabold text-ink">{{ t('home.' + trust.key) }}</b>
                        <small class="text-[11.5px] text-muted">{{ t('home.' + trust.desc) }}</small>
                    </span>
                </div>
            </div>
        </section>

        <!-- ================= CATEGORIES ================= -->
        <section v-if="data.categories?.length > 1" class="container-page mt-12">
            <SectionHeader
                eyebrow="اختيارات نضارة"
                :title="t('home.categories_title')"
                :subtitle="t('home.categories_subtitle')"
                :link="url.catalog"
                :link-label="t('common.see_all')"
            />

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                <Link
                    v-for="category in data.categories"
                    :key="category.id"
                    :href="url.category(category.slug)"
                    class="group flex flex-col items-center gap-3 rounded-2xl border border-line bg-white px-4 py-6 text-center shadow-card transition hover:-translate-y-1 hover:border-primary-200 hover:shadow-float"
                >
                    <span
                        class="grid h-14 w-14 place-items-center rounded-2xl transition group-hover:scale-105"
                        :style="{ backgroundColor: categoryTheme(category.slug).bg, color: categoryTheme(category.slug).color }"
                    >
                        <Icon :name="categoryTheme(category.slug).icon" :size="27" />
                    </span>
                    <b class="text-[13.5px] font-extrabold text-ink">{{ category.name }}</b>
                    <small class="text-[11px] font-semibold text-gray-400">{{ t('common.products', { count: category.products_count }) }}</small>
                </Link>
            </div>
        </section>

        <!-- ================= FEATURED ================= -->
        <section v-if="data.featured?.length" class="container-page mt-12">
            <SectionHeader
                eyebrow="مختارة بعناية"
                :title="t('home.featured_title')"
                :subtitle="t('home.featured_subtitle')"
                :link="url.catalog"
                :link-label="t('common.see_all')"
            />

            <div class="grid grid-cols-2 gap-3.5 sm:gap-4 lg:grid-cols-4">
                <ProductCard v-for="product in data.featured" :key="product.id" :product="product" />
            </div>
        </section>

        <!-- ================= DEALS PROMO ================= -->
        <section v-if="data.deals?.length" class="container-page mt-12">
            <div class="relative mb-6 overflow-hidden rounded-[24px] bg-gradient-to-br from-slate-900 via-indigo-950 to-indigo-900 px-6 py-8 text-white sm:px-10">
                <div class="pointer-events-none absolute -end-16 -top-24 h-72 w-72 rounded-full bg-primary-500/40 blur-3xl"></div>
                <div class="pointer-events-none absolute -start-10 bottom-0 h-56 w-56 rounded-full bg-amber-400/20 blur-3xl"></div>

                <div class="relative flex flex-col items-start justify-between gap-6 lg:flex-row lg:items-center">
                    <div class="max-w-xl">
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3.5 py-1.5 text-[11px] font-bold ring-1 ring-white/15">
                            <Icon name="gift" :size="14" class="text-amber-300" />
                            {{ t('home.hero_secondary') }}
                        </span>
                        <h3 class="mt-3 text-2xl font-black leading-tight sm:text-[30px]">
                            {{ t('home.deals_title') }}
                            <span class="text-amber-300">— {{ maxDiscount }}%</span>
                        </h3>
                        <p class="mt-2 text-[13px] text-indigo-200">{{ t('home.deals_subtitle') }}</p>
                    </div>

                    <Link :href="url.deals" class="btn bg-white !px-6 !py-3 text-indigo-900 hover:bg-indigo-50">
                        {{ t('common.shop_now') }}
                        <Icon name="arrow-right" :size="17" class="rtl:rotate-180" />
                    </Link>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3.5 sm:gap-4 lg:grid-cols-4">
                <ProductCard v-for="product in data.deals.slice(0, 4)" :key="product.id" :product="product" />
            </div>
        </section>

        <!-- ================= BEST SELLERS ================= -->
        <section v-if="data.best_sellers?.length" class="container-page mt-12">
            <SectionHeader
                eyebrow="اختيارات العملاء"
                :title="t('home.best_title')"
                :subtitle="t('home.best_subtitle')"
                :link="url.catalog"
                :link-label="t('common.see_all')"
            />

            <div class="grid grid-cols-2 gap-3.5 sm:gap-4 lg:grid-cols-4">
                <ProductCard v-for="product in data.best_sellers.slice(0, 4)" :key="product.id" :product="product" />
            </div>
        </section>

        <!-- ================= NEW ARRIVALS ================= -->
        <section v-if="data.new_arrivals?.length" class="container-page mt-12">
            <SectionHeader
                eyebrow="أحدث الإضافات"
                :title="t('home.new_title')"
                :subtitle="t('home.new_subtitle')"
                :link="url.catalog"
                :link-label="t('common.see_all')"
            />

            <div class="grid grid-cols-2 gap-3.5 sm:gap-4 lg:grid-cols-4">
                <ProductCard v-for="product in data.new_arrivals.slice(0, 4)" :key="product.id" :product="product" />
            </div>
        </section>

        <!-- ================= VENDORS ================= -->
        <section v-if="data.vendors?.length" class="container-page mt-12">
            <SectionHeader
                eyebrow="شركاؤنا"
                :title="t('home.vendors_title')"
                :subtitle="t('home.vendors_subtitle')"
                :link="url.catalog"
                :link-label="t('common.see_all')"
            />

            <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    v-for="vendor in data.vendors"
                    :key="vendor.id"
                    :href="url.vendor(vendor.slug)"
                    class="group flex items-center gap-4 rounded-2xl border border-line bg-white p-4 shadow-card transition hover:-translate-y-1 hover:border-primary-200 hover:shadow-float"
                >
                    <span class="grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-500 to-indigo-800 text-lg font-black text-white">
                        <img v-if="vendor.logo" :src="vendor.logo" :alt="vendor.name" class="h-full w-full object-cover" />
                        <template v-else>{{ vendor.initials }}</template>
                    </span>
                    <span class="min-w-0 flex-1">
                        <b class="block truncate text-[13.5px] font-extrabold text-ink group-hover:text-primary-600">{{ vendor.name }}</b>
                        <small class="mt-0.5 block text-[11.5px] font-semibold text-gray-400">
                            {{ t('common.products', { count: vendor.products_count }) }}
                        </small>
                        <span class="mt-1.5 inline-flex items-center gap-1 text-[11px] font-bold text-primary-600">
                            {{ t('common.view_store') }}
                            <Icon name="arrow-right" :size="12" class="rtl:rotate-180" />
                        </span>
                    </span>
                </Link>
            </div>
        </section>

        <!-- ================= STATS + CTA ================= -->
        <section class="container-page mt-12">
            <div class="grid gap-4 rounded-[24px] border border-line bg-white p-6 shadow-card sm:grid-cols-3 sm:p-8">
                <div v-for="stat in stats" :key="stat.key" class="flex items-center gap-4">
                    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-primary-50 text-primary-600">
                        <Icon :name="stat.icon" :size="23" />
                    </span>
                    <span class="flex flex-col leading-tight">
                        <b class="price text-2xl text-ink">{{ Number(stat.value || 0).toLocaleString('en-US') }}+</b>
                        <small class="text-[12px] font-semibold text-muted">{{ t('home.' + stat.key) }}</small>
                    </span>
                </div>
            </div>

            <div class="mt-4 overflow-hidden rounded-[24px] bg-gradient-to-br from-primary-600 via-indigo-700 to-indigo-900 px-6 py-9 text-white sm:px-10">
                <div class="flex flex-col items-start justify-between gap-5 sm:flex-row sm:items-center">
                    <div>
                        <h3 class="text-2xl font-black">{{ t('home.cta_title') }}</h3>
                        <p class="mt-1.5 max-w-lg text-[13.5px] text-indigo-100">{{ t('home.cta_subtitle') }}</p>
                    </div>
                    <a href="#" class="btn bg-white !px-6 !py-3 text-indigo-800 hover:bg-indigo-50">
                        {{ t('home.cta_button') }}
                        <Icon name="arrow-right" :size="17" class="rtl:rotate-180" />
                    </a>
                </div>
            </div>
        </section>
    </StorefrontLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import StorefrontLayout from '../Layouts/StorefrontLayout.vue';
import ProductCard from '../Components/ProductCard.vue';
import SectionHeader from '../Components/SectionHeader.vue';
import Icon from '../Components/Icon.vue';
import { formatPrice, useStore } from '../lib/store';

const props = defineProps({
    data: { type: Object, required: true },
    gateways: { type: Array, default: () => [] },
    recentOrders: { type: Array, default: () => [] },
});

const { t, url, store } = useStore();
const heroBroken = ref(false);

const heroProduct = computed(() => props.data.hero?.product || null);

const heroTitle = computed(() => {
    const raw = t('home.hero_title');
    const words = raw.split(' ');
    const last = words.pop() || '';
    return { lead: words.join(' '), accent: last };
});

const heroTrust = [
    { key: 'trust_secure', icon: 'shield' },
    { key: 'trust_shipping', icon: 'truck' },
    { key: 'trust_returns', icon: 'refresh' },
];

const trustStrip = [
    { key: 'trust_shipping', desc: 'trust_shipping_desc', icon: 'truck' },
    { key: 'trust_secure', desc: 'trust_secure_desc', icon: 'shield' },
    { key: 'trust_returns', desc: 'trust_returns_desc', icon: 'refresh' },
    { key: 'trust_support', desc: 'trust_support_desc', icon: 'headset' },
];

const stats = computed(() => [
    { key: 'stats_products', icon: 'package', value: props.data.stats?.products },
    { key: 'stats_vendors', icon: 'user', value: props.data.stats?.vendors },
    { key: 'stats_categories', icon: 'filter', value: props.data.stats?.categories },
]);

const maxDiscount = computed(() => {
    const values = (props.data.deals || []).map((product) => Number(product.discount_percent || 0));
    return Math.max(0, ...values);
});

const categoryThemes = {
    electronics: { bg: '#EEF2FF', color: '#4F46E5', icon: 'sliders' },
    fashion: { bg: '#FDF2F8', color: '#DB2777', icon: 'bag' },
    'home-kitchen': { bg: '#FFF7ED', color: '#EA580C', icon: 'home' },
    beauty: { bg: '#F5F3FF', color: '#7C3AED', icon: 'sparkles' },
    'skin-care': { bg: '#FFF1F2', color: '#E11D48', icon: 'sparkles' },
    sports: { bg: '#ECFDF5', color: '#059669', icon: 'refresh' },
    books: { bg: '#EFF6FF', color: '#2563EB', icon: 'package' },
};

const categoryPalette = Object.values(categoryThemes);

function categoryTheme(slug) {
    if (categoryThemes[slug]) return categoryThemes[slug];

    const index = Math.abs(String(slug).split('').reduce((sum, char) => sum + char.charCodeAt(0), 0)) % categoryPalette.length;

    return categoryPalette[index];
}
</script>
