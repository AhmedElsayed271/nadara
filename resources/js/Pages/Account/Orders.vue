<template>
    <AccountLayout :title="t('account.orders')" :subtitle="t('account.welcome', { name: authUser?.name })">
        <EmptyState v-if="!orders.data.length" icon="package" :title="t('account.orders_empty')">
            <Link :href="url.catalog" class="btn-primary">{{ t('common.shop_now') }}</Link>
        </EmptyState>

        <div v-else class="space-y-3">
            <div v-for="order in orders.data" :key="order.number" class="card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-canvas/60 px-4 py-3">
                    <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5">
                        <span class="flex flex-col">
                            <small class="text-[10px] font-semibold text-gray-400">{{ t('account.order_number') }}</small>
                            <b class="price text-[13px] text-ink" dir="ltr">#{{ order.number }}</b>
                        </span>
                        <span class="flex flex-col">
                            <small class="text-[10px] font-semibold text-gray-400">{{ t('account.order_date') }}</small>
                            <b class="text-[12px] font-bold text-ink">{{ order.placed_at_label }}</b>
                        </span>
                        <span class="flex flex-col">
                            <small class="text-[10px] font-semibold text-gray-400">{{ t('account.order_total') }}</small>
                            <b class="price text-[13px] text-ink">{{ formatPrice(order.grand_total, order.currency || store.currency_symbol) }}</b>
                        </span>
                    </div>

                    <span class="badge" :class="statusClass(order.status)">{{ order.status_label }}</span>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5">
                    <div class="flex items-center gap-4 text-[12px] font-semibold text-gray-500">
                        <span class="flex items-center gap-1.5">
                            <Icon name="package" :size="15" class="text-primary-600" />
                            {{ t('checkout.items_count', { count: order.items_count }) }}
                        </span>
                        <span v-if="order.payment" class="flex items-center gap-1.5">
                            <Icon :name="order.payment.provider === 'cod' ? 'truck' : 'credit-card'" :size="15" class="text-primary-600" />
                            {{ order.payment.provider_label }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <Link :href="url.order(order.number)" class="btn-secondary btn-sm">
                            {{ t('account.order_details') }}
                        </Link>
                        <button
                            v-if="order.can_pay"
                            type="button"
                            class="btn-primary btn-sm"
                            @click="payNow(order)"
                        >
                            <Icon name="credit-card" :size="14" />
                            {{ t('common.total') }} {{ formatPrice(order.grand_total, order.currency || store.currency_symbol) }}
                        </button>
                    </div>
                </div>
            </div>

            <Pagination :paginator="orders" class="pt-2" />
        </div>
    </AccountLayout>
</template>

<script setup>
import { Link, router } from '@inertiajs/vue3';
import AccountLayout from '../../Layouts/AccountLayout.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Pagination from '../../Components/Pagination.vue';
import Icon from '../../Components/Icon.vue';
import { formatPrice, useStore } from '../../lib/store';

defineProps({
    orders: { type: Object, required: true },
});

const { t, url, store, authUser } = useStore();

function statusClass(status) {
    return {
        'badge-success': status === 'delivered' || status === 'paid' || status === 'processing',
        'badge-warning': status === 'pending_payment' || status === 'shipped',
        'badge-danger': status === 'failed' || status === 'cancelled',
        'badge-primary': !['delivered', 'paid', 'processing', 'pending_payment', 'shipped', 'failed', 'cancelled'].includes(status),
    };
}

function payNow(order) {
    router.post(url.payOrder(order.number));
}
</script>
