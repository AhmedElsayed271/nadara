<template>
    <StorefrontLayout>
        <div class="container-page py-10">
            <div class="mx-auto max-w-2xl">
                <div class="card overflow-hidden">
                    <div class="bg-gradient-to-br from-emerald-500 to-emerald-700 px-6 py-8 text-center text-white">
                        <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-white/15 ring-1 ring-white/25">
                            <Icon name="check-circle" :size="34" />
                        </span>
                        <h1 class="mt-4 text-2xl font-black">{{ t('checkout.success_title') }}</h1>
                        <p class="mt-1.5 text-[13px] text-emerald-100">{{ t('checkout.success_desc', { number: order.number }) }}</p>
                    </div>

                    <div class="p-5 sm:p-6">
                        <div class="grid gap-3 rounded-xl bg-canvas p-4 sm:grid-cols-3">
                            <div class="flex flex-col">
                                <small class="text-[10.5px] font-semibold text-gray-400">{{ t('account.order_number') }}</small>
                                <b class="price text-[13.5px] text-ink" dir="ltr">#{{ order.number }}</b>
                            </div>
                            <div class="flex flex-col">
                                <small class="text-[10.5px] font-semibold text-gray-400">{{ t('account.order_status') }}</small>
                                <b class="text-[13px] font-extrabold text-emerald-600">{{ order.status_label }}</b>
                            </div>
                            <div class="flex flex-col">
                                <small class="text-[10.5px] font-semibold text-gray-400">{{ t('account.order_total') }}</small>
                                <b class="price text-[13.5px] text-ink">{{ formatPrice(order.grand_total, order.currency || store.currency_symbol) }}</b>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center gap-2 rounded-xl border border-line px-4 py-3">
                            <Icon :name="order.payment?.provider === 'cod' ? 'truck' : 'credit-card'" :size="18" class="text-primary-600" />
                            <div class="flex-1">
                                <small class="block text-[10.5px] font-semibold text-gray-400">{{ t('account.payment_method') }}</small>
                                <b class="text-[12.5px] font-extrabold text-ink">{{ order.payment?.provider_label || t('checkout.payment_cod') }}</b>
                            </div>
                            <span class="badge" :class="order.payment_status === 'paid' ? 'badge-success' : 'badge-warning'">
                                {{ order.payment_status_label }}
                            </span>
                        </div>

                        <div class="mt-4 space-y-2">
                            <div v-for="item in order.items" :key="item.id" class="flex items-center gap-3 text-[12px]">
                                <span class="h-9 w-9 shrink-0 overflow-hidden rounded-lg bg-gray-50">
                                    <img v-if="item.image" :src="item.image" :alt="item.title" class="h-full w-full object-cover" />
                                    <span v-else class="flex h-full w-full items-center justify-center text-gray-400"><Icon name="package" :size="16" /></span>
                                </span>
                                <span class="min-w-0 flex-1 truncate font-semibold text-gray-600">{{ item.title }} × {{ item.quantity }}</span>
                                <span class="price text-ink">{{ formatPrice(item.line_total, order.currency || store.currency_symbol) }}</span>
                            </div>
                        </div>

                        <div class="mt-5 flex flex-col gap-2.5 sm:flex-row">
                            <button
                                v-if="order.can_pay"
                                type="button"
                                class="btn-primary flex-1 !py-3"
                                :disabled="paying"
                                @click="payNow"
                            >
                                <Icon :name="paying ? 'loader' : 'credit-card'" :size="18" :class="paying ? 'animate-spin' : ''" />
                                {{ t('checkout.success_pay') }}
                            </button>
                            <Link v-if="authUser" :href="url.order(order.number)" class="btn-secondary flex-1 !py-3">
                                <Icon name="package" :size="17" />
                                {{ t('checkout.success_view') }}
                            </Link>
                            <Link :href="url.catalog" class="btn-ghost !py-3" :class="order.can_pay || authUser ? '' : 'flex-1'">
                                {{ t('common.continue_shopping') }}
                            </Link>
                        </div>
                    </div>
                </div>

                <p class="mt-4 flex items-center justify-center gap-1.5 text-center text-[11px] font-semibold text-gray-400">
                    <Icon name="mail" :size="14" />
                    {{ t('footer.contact') }}: {{ store.contact_email || store.contact_phone || '—' }}
                </p>
            </div>
        </div>
    </StorefrontLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import StorefrontLayout from '../../Layouts/StorefrontLayout.vue';
import Icon from '../../Components/Icon.vue';
import { formatPrice, useStore } from '../../lib/store';

const props = defineProps({
    order: { type: Object, required: true },
});

const { t, url, store, authUser } = useStore();
const paying = ref(false);

function payNow() {
    if (paying.value) return;

    paying.value = true;

    router.post(url.payOrder(props.order.number), {}, {
        onFinish: () => (paying.value = false),
    });
}
</script>
