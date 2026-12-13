<template>
    <StorefrontLayout>
        <div class="container-page pt-6">
            <nav class="mb-4 flex flex-wrap items-center gap-1.5 text-[12px] font-semibold text-gray-400">
                <Link :href="url.home" class="transition hover:text-primary-600">{{ t('catalog.home') }}</Link>
                <Icon name="chevron-left" :size="13" class="rtl:rotate-180" />
                <Link :href="url.catalog" class="transition hover:text-primary-600">{{ t('catalog.title') }}</Link>
                <template v-if="product.categories?.[0]">
                    <Icon name="chevron-left" :size="13" class="rtl:rotate-180" />
                    <Link :href="url.category(product.categories[0].slug)" class="transition hover:text-primary-600">
                        {{ product.categories[0].name }}
                    </Link>
                </template>
                <Icon name="chevron-left" :size="13" class="rtl:rotate-180" />
                <span class="line-clamp-1 max-w-[180px] text-ink">{{ product.title }}</span>
            </nav>

            <div class="grid gap-6 lg:grid-cols-[1fr_480px]">
                <!-- Gallery -->
                <div class="card overflow-hidden p-4">
                    <div class="relative aspect-square overflow-hidden rounded-xl bg-gray-50">
                        <img
                            v-if="activeImage && !imageBroken"
                            :src="activeImage"
                            :alt="product.title"
                            class="h-full w-full object-cover"
                            @error="imageBroken = true"
                        />
                        <div v-else class="flex h-full w-full flex-col items-center justify-center gap-3 bg-gradient-to-br from-indigo-500 to-indigo-900 text-white/90">
                            <Icon name="package" :size="70" />
                            <span class="text-sm font-bold">{{ product.title }}</span>
                        </div>

                        <span v-if="product.discount_percent > 0" class="absolute start-3 top-3 rounded-lg bg-gradient-to-br from-orange-500 to-red-500 px-3 py-1.5 text-xs font-extrabold text-white shadow">
                            {{ t('common.off', { percent: product.discount_percent }) }}
                        </span>
                    </div>

                    <div v-if="gallery.length > 1" class="mt-3 flex gap-2 overflow-x-auto pb-1 no-scrollbar">
                        <button
                            v-for="(image, index) in gallery"
                            :key="index"
                            type="button"
                            class="h-16 w-16 shrink-0 overflow-hidden rounded-xl border-2 transition"
                            :class="index === activeIndex ? 'border-primary-600' : 'border-transparent opacity-70 hover:opacity-100'"
                            @click="selectImage(index)"
                        >
                            <img :src="image" :alt="`${product.title} ${index + 1}`" class="h-full w-full object-cover" />
                        </button>
                    </div>
                </div>

                <!-- Details -->
                <div class="card p-5 sm:p-6">
                    <Link v-if="product.vendor" :href="url.vendor(product.vendor.slug)" class="inline-flex items-center gap-1.5 text-[12px] font-bold text-primary-600 hover:underline">
                        <Icon name="user" :size="14" />
                        {{ product.vendor.name }}
                    </Link>

                    <h1 class="mt-2 text-xl font-black leading-snug text-ink sm:text-2xl">{{ product.title }}</h1>

                    <div class="mt-2.5 flex flex-wrap items-center gap-3">
                        <RatingStars :rating="product.rating" :count="product.reviews_count" />
                        <span class="h-3 w-px bg-line"></span>
                        <span class="flex items-center gap-1.5 text-[11.5px] font-bold" :class="product.in_stock ? 'text-emerald-600' : 'text-red-500'">
                            <span class="h-1.5 w-1.5 rounded-full" :class="product.in_stock ? 'bg-emerald-500' : 'bg-red-500'"></span>
                            {{ product.in_stock ? t('common.in_stock') : t('common.out_of_stock') }}
                        </span>
                        <span v-if="product.sku" class="text-[11.5px] font-semibold text-gray-400">{{ t('product.sku') }}: <span dir="ltr">{{ product.sku }}</span></span>
                    </div>

                    <div class="mt-5 rounded-2xl bg-canvas p-4">
                        <div class="flex flex-wrap items-end gap-3">
                            <span class="price text-3xl text-ink">{{ formatPrice(product.price, store.currency_symbol) }}</span>
                            <span v-if="product.compare_at_price > product.price" class="price text-base text-gray-400 line-through">
                                {{ formatPrice(product.compare_at_price, store.currency_symbol) }}
                            </span>
                            <span v-if="product.discount_percent > 0" class="badge-danger mb-1">
                                {{ t('common.off', { percent: product.discount_percent }) }}
                            </span>
                        </div>
                        <p v-if="product.is_low_stock" class="mt-2 flex items-center gap-1.5 text-[11.5px] font-bold text-amber-600">
                            <Icon name="alert-circle" :size="14" />
                            {{ t('common.low_stock', { count: product.quantity }) }}
                        </p>
                    </div>

                    <div class="mt-5">
                        <label class="label">{{ t('common.quantity') }}</label>
                        <div class="flex flex-wrap items-center gap-3">
                            <QuantityStepper v-model="quantity" :min="1" :max="Math.max(1, Math.min(product.quantity, 99))" />
                            <span class="text-[11.5px] font-semibold text-gray-400">
                                {{ t('cart.only_left', { count: product.quantity }) }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-col gap-2.5 sm:flex-row">
                        <button
                            type="button"
                            class="btn-primary flex-1 !py-3"
                            :disabled="!product.in_stock || loading"
                            @click="addToCart(false)"
                        >
                            <Icon :name="added ? 'check' : 'cart'" :size="18" />
                            {{ added ? t('product.added') : t('product.add_to_cart') }}
                        </button>
                        <button
                            type="button"
                            class="btn-secondary flex-1 !py-3"
                            :disabled="!product.in_stock || loading"
                            @click="addToCart(true)"
                        >
                            <Icon name="sparkles" :size="18" class="text-accent" />
                            {{ t('product.buy_now') }}
                        </button>
                    </div>

                    <div class="mt-5 grid grid-cols-3 gap-2 border-t border-line pt-4">
                        <div v-for="item in perks" :key="item.label" class="flex flex-col items-center gap-1.5 text-center">
                            <Icon :name="item.icon" :size="19" class="text-primary-600" />
                            <span class="text-[10.5px] font-bold text-gray-600">{{ item.label }}</span>
                        </div>
                    </div>

                    <div v-if="product.vendor" class="mt-5 flex items-center gap-3 rounded-xl border border-line p-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center overflow-hidden rounded-xl bg-primary-600 text-sm font-black text-white">
                            <img v-if="product.vendor.avatar" :src="product.vendor.avatar" :alt="product.vendor.name" class="h-full w-full object-cover" />
                            <template v-else>{{ initials(product.vendor.name) }}</template>
                        </span>
                        <div class="min-w-0 flex-1">
                            <small class="block text-[10px] font-semibold text-gray-400">{{ t('product.vendor') }}</small>
                            <b class="block truncate text-[13px] font-extrabold text-ink">{{ product.vendor.name }}</b>
                        </div>
                        <Link :href="url.vendor(product.vendor.slug)" class="btn-secondary btn-sm shrink-0">
                            {{ t('common.view_store') }}
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Description -->
            <div class="card mt-6 p-5 sm:p-6">
                <div class="mb-4 flex items-center gap-1 border-b border-line">
                    <button type="button" class="relative px-4 py-3 text-[13px] font-extrabold transition" :class="tab === 'description' ? 'text-primary-600' : 'text-gray-500'" @click="tab = 'description'">
                        {{ t('product.description') }}
                        <span v-if="tab === 'description'" class="absolute inset-x-0 -bottom-px h-0.5 rounded-full bg-primary-600"></span>
                    </button>
                    <button type="button" class="relative px-4 py-3 text-[13px] font-extrabold transition" :class="tab === 'details' ? 'text-primary-600' : 'text-gray-500'" @click="tab = 'details'">
                        {{ t('product.details') }}
                        <span v-if="tab === 'details'" class="absolute inset-x-0 -bottom-px h-0.5 rounded-full bg-primary-600"></span>
                    </button>
                </div>

                <div v-if="tab === 'description'" class="text-[13.5px] leading-relaxed text-gray-600">
                    <p class="whitespace-pre-line">{{ product.description || '—' }}</p>
                </div>

                <dl v-else class="grid gap-x-8 gap-y-3 text-[13px] sm:grid-cols-2">
                    <div class="flex justify-between gap-4 border-b border-line py-2">
                        <dt class="font-semibold text-gray-400">{{ t('product.sku') }}</dt>
                        <dd class="font-bold text-ink" dir="ltr">{{ product.sku || '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-line py-2">
                        <dt class="font-semibold text-gray-400">{{ t('product.availability') }}</dt>
                        <dd class="font-bold" :class="product.in_stock ? 'text-emerald-600' : 'text-red-500'">
                            {{ product.in_stock ? t('common.in_stock') : t('common.out_of_stock') }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-line py-2">
                        <dt class="font-semibold text-gray-400">{{ t('product.vendor') }}</dt>
                        <dd class="font-bold text-ink">{{ product.vendor?.name || '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-line py-2">
                        <dt class="font-semibold text-gray-400">{{ t('common.categories') }}</dt>
                        <dd class="font-bold text-ink">{{ product.categories?.map((c) => c.name).join('، ') || '—' }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Related -->
            <section v-if="related.length" class="mt-10">
                <SectionHeader eyebrow="اكتشف المزيد" :title="t('product.related')" :link="url.catalog" :link-label="t('common.see_all')" />
                <div class="grid grid-cols-2 gap-3.5 sm:gap-4 lg:grid-cols-4">
                    <ProductCard v-for="item in related" :key="item.id" :product="item" />
                </div>
            </section>
        </div>
    </StorefrontLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import StorefrontLayout from '../../Layouts/StorefrontLayout.vue';
import ProductCard from '../../Components/ProductCard.vue';
import SectionHeader from '../../Components/SectionHeader.vue';
import RatingStars from '../../Components/RatingStars.vue';
import QuantityStepper from '../../Components/QuantityStepper.vue';
import Icon from '../../Components/Icon.vue';
import { formatPrice, useStore } from '../../lib/store';

const props = defineProps({
    product: { type: Object, required: true },
    related: { type: Array, default: () => [] },
});

const { t, url, store } = useStore();

const gallery = computed(() => {
    const images = Array.isArray(props.product.gallery) ? props.product.gallery.filter(Boolean) : [];

    if (props.product.image && !images.includes(props.product.image)) {
        images.unshift(props.product.image);
    }

    return images;
});

const activeIndex = ref(0);
const activeImage = computed(() => gallery.value[activeIndex.value] || props.product.image || null);
const imageBroken = ref(false);

const quantity = ref(1);
const loading = ref(false);
const added = ref(false);
const tab = ref('description');

const perks = computed(() => [
    { icon: 'truck', label: t('home.trust_shipping') },
    { icon: 'shield', label: t('home.trust_secure') },
    { icon: 'refresh', label: t('home.trust_returns') },
]);

watch(
    () => props.product.id,
    () => {
        activeIndex.value = 0;
        imageBroken.value = false;
        quantity.value = 1;
    }
);

function selectImage(index) {
    activeIndex.value = index;
    imageBroken.value = false;
}

function initials(name) {
    return String(name || '')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0])
        .join('')
        .toUpperCase();
}

function addToCart(buyNow) {
    if (!props.product.in_stock || loading.value) return;

    loading.value = true;

    router.post(
        url.cartStore(props.product.id),
        { quantity: quantity.value, buy_now: buyNow ? 1 : 0 },
        {
            preserveScroll: !buyNow,
            onSuccess: () => {
                if (!buyNow) {
                    added.value = true;
                    setTimeout(() => (added.value = false), 1800);
                }
            },
            onFinish: () => (loading.value = false),
        }
    );
}
</script>
