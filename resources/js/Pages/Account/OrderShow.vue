<template>
    <AccountLayout :title="t('account.order_details')" :subtitle="`#${order.number}`">
        <div class="space-y-4">
            <!-- Header -->
            <div class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="price text-lg text-ink" dir="ltr">#{{ order.number }}</h2>
                            <span class="badge" :class="statusClass(order.status)">{{ order.status_label }}</span>
                            <span class="badge" :class="order.payment_status === 'paid' ? 'badge-success' : 'badge-warning'">
                                {{ order.payment_status_label }}
                            </span>
                        </div>
                        <p class="mt-1 text-[11.5px] font-semibold text-gray-400">{{ order.placed_at_label }}</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button v-if="order.can_pay" type="button" class="btn-primary btn-sm" @click="payNow">
                            <Icon name="credit-card" :size="15" />
                            {{ t('account.pay_again') }}
                        </button>
                        <button
                            v-if="order.can_cancel"
                            type="button"
                            class="btn-secondary btn-sm !text-red-600 hover:!bg-red-50"
                            @click="cancelOrder"
                        >
                            <Icon name="x" :size="15" />
                            {{ t('account.cancel_order') }}
                        </button>
                        <Link :href="url.orders" class="btn-ghost btn-sm">{{ t('common.back') }}</Link>
                    </div>
                </div>
            </div>

            <div class="grid gap-4 lg:grid-cols-[1fr_320px]">
                <!-- Items -->
                <div class="space-y-4">
                    <div class="card overflow-hidden">
                        <h3 class="border-b border-line px-4 py-3 text-[13px] font-extrabold text-ink">{{ t('account.order_items') }}</h3>
                        <div class="divide-y divide-line">
                            <div v-for="item in order.items" :key="item.id" class="flex items-center gap-3 px-4 py-3">
                                <span class="h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-gray-50">
                                    <img v-if="item.image" :src="item.image" :alt="item.title" class="h-full w-full object-cover" />
                                    <span v-else class="flex h-full w-full items-center justify-center text-gray-400"><Icon name="package" :size="20" /></span>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <Link v-if="item.product_slug" :href="url.product(item.product_slug)" class="block truncate text-[12.5px] font-bold text-ink hover:text-primary-600">
                                        {{ item.title }}
                                    </Link>
                                    <b v-else class="block truncate text-[12.5px] font-bold text-ink">{{ item.title }}</b>
                                    <small class="text-[10.5px] font-semibold text-gray-400">{{ item.vendor }} · {{ formatPrice(item.unit_price, order.currency || store.currency_symbol) }} × {{ item.quantity }}</small>
                                </div>
                                <span class="price text-[12.5px] text-ink">{{ formatPrice(item.line_total, order.currency || store.currency_symbol) }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Timeline -->
                    <div v-if="order.histories?.length" class="card p-4">
                        <h3 class="mb-3 text-[13px] font-extrabold text-ink">{{ t('account.order_timeline') }}</h3>
                        <ol class="relative space-y-4 border-s-2 border-line ps-4" :class="'border-line'">
                            <li v-for="(history, index) in order.histories" :key="index" class="relative">
                                <span class="absolute -start-[21px] top-1 grid h-2.5 w-2.5 place-items-center rounded-full ring-4 ring-white" :class="index === order.histories.length - 1 ? 'bg-primary-600' : 'bg-gray-300'"></span>
                                <b class="block text-[12px] font-extrabold text-ink">{{ history.label }}</b>
                                <p v-if="history.note" class="mt-0.5 text-[11.5px] text-gray-500">{{ history.note }}</p>
                                <small class="mt-0.5 block text-[10px] font-semibold text-gray-400">{{ history.at_label }}</small>
                            </li>
                        </ol>
                    </div>
                </div>

                <!-- Side -->
                <div class="space-y-4">
                    <div class="card p-4">
                        <h3 class="mb-3 text-[13px] font-extrabold text-ink">{{ t('common.total') }}</h3>
                        <dl class="space-y-2 text-[12.5px]">
                            <div class="flex items-center justify-between">
                                <dt class="font-semibold text-gray-500">{{ t('common.subtotal') }}</dt>
                                <dd class="price text-ink">{{ formatPrice(order.subtotal, order.currency || store.currency_symbol) }}</dd>
                            </div>
                            <div v-if="order.discount_total > 0" class="flex items-center justify-between">
                                <dt class="font-semibold text-gray-500">{{ t('common.deals') }}</dt>
                                <dd class="price text-emerald-600">-{{ formatPrice(order.discount_total, order.currency || store.currency_symbol) }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="font-semibold text-gray-500">{{ t('common.shipping') }}</dt>
                                <dd class="price" :class="order.shipping_total > 0 ? 'text-ink' : 'text-emerald-600'">
                                    {{ order.shipping_total > 0 ? formatPrice(order.shipping_total, order.currency || store.currency_symbol) : t('common.free') }}
                                </dd>
                            </div>
                            <div v-if="order.tax_total > 0" class="flex items-center justify-between">
                                <dt class="font-semibold text-gray-500">{{ t('common.tax') }}</dt>
                                <dd class="price text-ink">{{ formatPrice(order.tax_total, order.currency || store.currency_symbol) }}</dd>
                            </div>
                            <div class="flex items-center justify-between border-t border-line pt-2.5">
                                <dt class="text-sm font-extrabold text-ink">{{ t('common.total') }}</dt>
                                <dd class="price text-base text-primary-600">{{ formatPrice(order.grand_total, order.currency || store.currency_symbol) }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div v-if="order.payment" class="card p-4">
                        <h3 class="mb-2.5 text-[13px] font-extrabold text-ink">{{ t('account.order_payment') }}</h3>
                        <div class="flex items-center gap-2.5 rounded-xl bg-canvas p-3">
                            <span class="grid h-9 w-9 place-items-center rounded-lg bg-white text-primary-600 shadow-sm">
                                <Icon :name="order.payment.provider === 'cod' ? 'truck' : 'credit-card'" :size="17" />
                            </span>
                            <div class="flex-1">
                                <b class="block text-[11.5px] font-extrabold text-ink">{{ order.payment.provider_label }}</b>
                                <small class="text-[10px] font-semibold text-gray-400">{{ order.payment.status_label }}</small>
                            </div>
                        </div>
                    </div>

                    <div v-if="order.shipping_address" class="card p-4">
                        <h3 class="mb-2 flex items-center gap-1.5 text-[13px] font-extrabold text-ink">
                            <Icon name="map-pin" :size="15" class="text-primary-600" />
                            {{ t('account.shipping_address') }}
                        </h3>
                        <p class="text-[11.5px] font-bold text-ink">{{ order.shipping_address.full_name }}</p>
                        <p class="mt-0.5 text-[11.5px] leading-relaxed text-gray-500">{{ order.shipping_address.line }}</p>
                        <p class="mt-1 text-[11px] font-semibold text-gray-500" dir="ltr">{{ order.shipping_address.phone }}</p>
                    </div>
                </div>
            </div>
        </div>
    </AccountLayout>
</template>

<script setup>
import { Link, router } from '@inertiajs/vue3';
import AccountLayout from '../../Layouts/AccountLayout.vue';
import Icon from '../../Components/Icon.vue';
import { formatPrice, useStore } from '../../lib/store';

const props = defineProps({
    order: { type: Object, required: true },
});

const { t, url, store } = useStore();

function statusClass(status) {
    return {
        'badge-success': status === 'delivered' || status === 'paid' || status === 'processing',
        'badge-warning': status === 'pending_payment' || status === 'shipped',
        'badge-danger': status === 'failed' || status === 'cancelled',
        'badge-primary': !['delivered', 'paid', 'processing', 'pending_payment', 'shipped', 'failed', 'cancelled'].includes(status),
    };
}

function payNow() {
    router.post(url.payOrder(props.order.number));
}

function cancelOrder() {
    if (!window.confirm(t('account.cancel_confirm'))) return;

    router.post(url.orderCancel(props.order.number));
}
</script>
