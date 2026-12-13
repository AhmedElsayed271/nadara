<template>
    <div class="group flex h-full flex-col overflow-hidden rounded-2xl border border-line bg-white shadow-card transition duration-200 hover:-translate-y-1 hover:shadow-float">
        <div class="relative block aspect-[1/.92] overflow-hidden" :class="!product.image ? `bg-gradient-to-br ${theme.gradient}` : 'bg-gray-50'">
            <Link :href="url.product(product.slug)" class="absolute inset-0">
                <img
                    v-if="product.image && !broken"
                    :src="product.image"
                    :alt="product.title"
                    loading="lazy"
                    class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                    @error="broken = true"
                />
                <div v-else class="flex h-full w-full flex-col items-center justify-center gap-3 text-white/90">
                    <span class="grid h-16 w-16 place-items-center rounded-2xl bg-white/15 ring-1 ring-white/25">
                        <Icon name="package" :size="30" />
                    </span>
                    <span class="text-2xl font-black tracking-tight">{{ theme.letter }}</span>
                </div>
            </Link>

            <span
                v-if="product.discount_percent > 0"
                class="absolute start-3 top-3 z-10 rounded-lg bg-gradient-to-br from-orange-500 to-red-500 px-2.5 py-1 text-[11px] font-extrabold text-white shadow"
            >
                {{ t('common.off', { percent: product.discount_percent }) }}
            </span>
            <span
                v-else-if="product.is_featured"
                class="absolute start-3 top-3 z-10 rounded-lg bg-emerald-500 px-2.5 py-1 text-[11px] font-extrabold text-white shadow"
            >
                {{ t('common.featured') }}
            </span>

            <button
                type="button"
                class="absolute end-3 top-3 z-10 grid h-8 w-8 place-items-center rounded-full bg-white/95 text-gray-500 shadow transition hover:text-red-500"
                :aria-label="t('common.add_to_cart')"
                @click.prevent
            >
                <Icon name="heart" :size="15" />
            </button>
        </div>

        <div class="flex flex-1 flex-col p-3.5">
            <Link
                v-if="product.vendor"
                :href="url.vendor(product.vendor.slug)"
                class="mb-1 text-[11px] font-bold text-primary-600 hover:underline"
            >
                {{ product.vendor.name }}
            </Link>

            <Link :href="url.product(product.slug)" class="mb-2 block min-h-[39px] text-[13.5px] font-bold leading-snug text-ink hover:text-primary-600">
                {{ product.title }}
            </Link>

            <RatingStars :rating="product.rating" :count="product.reviews_count" class="mb-2.5" />

            <div class="mt-auto flex items-end justify-between gap-2">
                <div class="flex flex-col leading-tight" :dir="'ltr'">
                    <span class="price text-base text-ink">
                        {{ formatPrice(product.price, store.currency_symbol) }}
                    </span>
                    <span v-if="product.compare_at_price > product.price" class="text-[11.5px] text-gray-400 line-through">
                        {{ formatPrice(product.compare_at_price, store.currency_symbol) }}
                    </span>
                </div>

                <button
                    type="button"
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary-600 transition hover:bg-primary-600 hover:text-white disabled:cursor-not-allowed disabled:opacity-40"
                    :disabled="!product.in_stock || loading"
                    :aria-label="t('common.add_to_cart')"
                    @click="addToCart"
                >
                    <Icon :name="added ? 'check' : 'plus'" :size="18" />
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import Icon from './Icon.vue';
import RatingStars from './RatingStars.vue';
import { formatPrice, useStore } from '../lib/store';

const props = defineProps({
    product: { type: Object, required: true },
});

const { t, url, store } = useStore();
const loading = ref(false);
const added = ref(false);
const broken = ref(false);

const themes = {
    electronics: { gradient: 'from-indigo-500 to-indigo-900', letter: 'E' },
    'home-kitchen': { gradient: 'from-sky-500 to-sky-900', letter: 'H' },
    fashion: { gradient: 'from-pink-500 to-pink-900', letter: 'F' },
    books: { gradient: 'from-amber-400 to-amber-700', letter: 'B' },
    beauty: { gradient: 'from-rose-400 to-rose-800', letter: 'B' },
    'skin-care': { gradient: 'from-rose-400 to-rose-800', letter: 'B' },
    sports: { gradient: 'from-emerald-500 to-emerald-800', letter: 'S' },
};

const theme = computed(() => themes[props.product.categories?.[0]?.slug] || themes.electronics);

function addToCart() {
    if (!props.product.in_stock || loading.value) return;

    loading.value = true;

    router.post(
        url.cartStore(props.product.id),
        { quantity: 1 },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                added.value = true;
                setTimeout(() => (added.value = false), 1500);
            },
            onFinish: () => (loading.value = false),
        }
    );
}
</script>
