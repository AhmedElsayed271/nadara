<template>
    <StorefrontLayout>
        <div class="container-page pt-6">
            <nav class="mb-4 flex items-center gap-1.5 text-[12px] font-semibold text-gray-400">
                <Link :href="url.home" class="transition hover:text-primary-600">{{ t('catalog.home') }}</Link>
                <Icon name="chevron-left" :size="13" class="rtl:rotate-180" />
                <span class="text-ink">{{ t('cart.title') }}</span>
            </nav>

            <div class="mb-5 flex items-center justify-between gap-4">
                <h1 class="text-2xl font-black tracking-tight text-ink">{{ t('cart.title') }}</h1>
                <span v-if="cart.count" class="badge-primary">{{ t('cart.in_cart', { count: cart.count }) }}</span>
            </div>

            <EmptyState
                v-if="!cart.items?.length"
                icon="cart"
                :title="t('cart.empty')"
                :description="t('cart.empty_desc')"
            >
                <Link :href="url.catalog" class="btn-primary">
                    <Icon name="bag" :size="17" />
                    {{ t('cart.continue') }}
                </Link>
            </EmptyState>

            <div v-else class="grid gap-5 lg:grid-cols-[1fr_360px]">
                <!-- Items -->
                <div class="space-y-3">
                    <div
                        v-for="item in cart.items"
                        :key="item.id"
                        class="card flex gap-3.5 p-3.5 sm:gap-4 sm:p-4"
                    >
                        <Link :href="url.product(item.product.slug)" class="h-24 w-24 shrink-0 overflow-hidden rounded-xl bg-gray-50 sm:h-28 sm:w-28">
                            <img v-if="item.product.image" :src="item.product.image" :alt="item.product.title" class="h-full w-full object-cover" />
                            <span v-else class="flex h-full w-full items-center justify-center bg-gradient-to-br from-indigo-500 to-indigo-900 text-white">
                                <Icon name="package" :size="30" />
                            </span>
                        </Link>

                        <div class="flex min-w-0 flex-1 flex-col">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <Link v-if="item.product.vendor" :href="url.vendor(item.product.vendor.slug)" class="text-[10.5px] font-bold text-primary-600 hover:underline">
                                        {{ item.product.vendor.name }}
                                    </Link>
                                    <Link :href="url.product(item.product.slug)" class="mt-0.5 block text-[13px] font-bold leading-snug text-ink hover:text-primary-600 sm:text-[14px]">
                                        {{ item.product.title }}
                                    </Link>
                                </div>
                                <button type="button" class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-gray-400 transition hover:bg-red-50 hover:text-red-500" :aria-label="t('cart.remove')" @click="removeItem(item)">
                                    <Icon name="trash" :size="16" />
                                </button>
                            </div>

                            <p v-if="item.issue" class="mt-1.5 flex items-center gap-1.5 text-[11px] font-bold text-amber-600">
                                <Icon name="alert-circle" :size="13" />
                                {{ item.issue }}
                            </p>

                            <div class="mt-auto flex flex-wrap items-end justify-between gap-2 pt-3">
                                <div class="flex flex-col">
                                    <small class="text-[10px] font-semibold text-gray-400">{{ t('cart.unit_price') }}</small>
                                    <span class="price text-[12.5px] text-gray-500">{{ formatPrice(item.unit_price, store.currency_symbol) }}</span>
                                </div>

                                <div class="flex items-center gap-3">
                                    <QuantityStepper
                                        :model-value="item.quantity"
                                        :min="1"
                                        :max="Math.max(1, Math.min(item.available_quantity || 99, 99))"
                                        @update:model-value="(value) => updateQuantity(item, value)"
                                    />
                                    <div class="flex flex-col items-end">
                                        <small class="text-[10px] font-semibold text-gray-400">{{ t('cart.line_total') }}</small>
                                        <span class="price text-[14px] text-ink">{{ formatPrice(item.line_total, store.currency_symbol) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <Link :href="url.catalog" class="btn-ghost !px-3">
                            <Icon name="arrow-left" :size="16" class="rtl:rotate-180" />
                            {{ t('cart.continue') }}
                        </Link>
                    </div>
                </div>

                <!-- Summary -->
                <aside class="lg:sticky lg:top-24 lg:self-start">
                    <div class="card p-5">
                        <h2 class="mb-4 text-base font-extrabold text-ink">{{ t('cart.summary') }}</h2>

                        <div class="mb-4 rounded-xl bg-canvas p-3">
                            <div class="mb-1.5 flex items-center justify-between text-[11px] font-bold">
                                <span class="text-gray-500">{{ t('common.free_shipping') }}</span>
                                <span v-if="cart.remaining_for_free_shipping > 0" class="text-primary-600">
                                    {{ t('cart.free_shipping_note', { amount: formatPrice(cart.remaining_for_free_shipping, store.currency_symbol) }) }}
                                </span>
                                <span v-else class="text-emerald-600">{{ t('cart.free_shipping_reached') }}</span>
                            </div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-white">
                                <div class="h-full rounded-full bg-gradient-to-r from-primary-500 to-emerald-500 transition-all" :style="{ width: shippingProgress + '%' }"></div>
                            </div>
                        </div>

                        <dl class="space-y-2.5 text-[13px]">
                            <div class="flex items-center justify-between">
                                <dt class="font-semibold text-gray-500">{{ t('common.subtotal') }}</dt>
                                <dd class="price text-ink">{{ formatPrice(cart.subtotal, store.currency_symbol) }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="font-semibold text-gray-500">{{ t('common.shipping') }}</dt>
                                <dd class="price" :class="cart.shipping > 0 ? 'text-ink' : 'text-emerald-600'">
                                    {{ cart.shipping > 0 ? formatPrice(cart.shipping, store.currency_symbol) : t('common.free') }}
                                </dd>
                            </div>
                            <div v-if="cart.tax > 0" class="flex items-center justify-between">
                                <dt class="font-semibold text-gray-500">{{ t('common.tax') }}</dt>
                                <dd class="price text-ink">{{ formatPrice(cart.tax, store.currency_symbol) }}</dd>
                            </div>
                            <div class="flex items-center justify-between border-t border-line pt-3">
                                <dt class="text-sm font-extrabold text-ink">{{ t('common.total') }}</dt>
                                <dd class="price text-lg text-primary-600">{{ formatPrice(cart.total, store.currency_symbol) }}</dd>
                            </div>
                        </dl>

                        <Link :href="url.checkout" class="btn-primary mt-4 w-full !py-3">
                            <Icon name="credit-card" :size="18" />
                            {{ t('cart.checkout') }}
                        </Link>

                        <p class="mt-3 flex items-center justify-center gap-1.5 text-center text-[10.5px] font-semibold text-gray-400">
                            <Icon name="lock" :size="13" class="text-emerald-500" />
                            {{ t('home.trust_secure_desc') }}
                        </p>
                    </div>

                    <div v-if="!authUser" class="mt-3 rounded-xl border border-primary-100 bg-primary-50 p-3.5 text-[11.5px] font-semibold leading-relaxed text-primary-700">
                        {{ t('cart.login_to_checkout') }}
                    </div>
                </aside>
            </div>
        </div>
    </StorefrontLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import StorefrontLayout from '../../Layouts/StorefrontLayout.vue';
import QuantityStepper from '../../Components/QuantityStepper.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Icon from '../../Components/Icon.vue';
import { formatPrice, useStore } from '../../lib/store';

const props = defineProps({
    cart: { type: Object, required: true },
});

const { t, url, store, authUser } = useStore();

const shippingProgress = computed(() => {
    const threshold = Number(props.cart.free_shipping_threshold || 0);

    if (threshold <= 0) return 100;

    return Math.min(100, Math.round((Number(props.cart.subtotal || 0) / threshold) * 100));
});

function updateQuantity(item, quantity) {
    if (quantity === item.quantity) return;

    router.post(
        url.cartUpdate(item.id),
        { quantity },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['cart', 'cartSummary', 'flash'],
        }
    );
}

function removeItem(item) {
    router.delete(url.cartDestroy(item.id), {
        preserveScroll: true,
        preserveState: true,
        only: ['cart', 'cartSummary', 'flash'],
    });
}
</script>
