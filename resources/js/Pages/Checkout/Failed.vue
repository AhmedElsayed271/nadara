<template>
    <StorefrontLayout>
        <div class="container-page py-10">
            <div class="mx-auto max-w-2xl">
                <div class="card overflow-hidden">
                    <div class="bg-gradient-to-br from-rose-500 to-red-700 px-6 py-8 text-center text-white">
                        <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-white/15 ring-1 ring-white/25">
                            <Icon name="alert-circle" :size="34" />
                        </span>
                        <h1 class="mt-4 text-2xl font-black">{{ t('checkout.failed_title') }}</h1>
                        <p class="mt-1.5 text-[13px] text-rose-100">{{ t('checkout.failed_desc') }}</p>
                    </div>

                    <div class="p-5 sm:p-6">
                        <div class="grid gap-3 rounded-xl bg-canvas p-4 sm:grid-cols-3">
                            <div class="flex flex-col">
                                <small class="text-[10.5px] font-semibold text-gray-400">{{ t('account.order_number') }}</small>
                                <b class="price text-[13.5px] text-ink" dir="ltr">#{{ order.number }}</b>
                            </div>
                            <div class="flex flex-col">
                                <small class="text-[10.5px] font-semibold text-gray-400">{{ t('account.order_status') }}</small>
                                <b class="text-[13px] font-extrabold text-red-600">{{ order.status_label }}</b>
                            </div>
                            <div class="flex flex-col">
                                <small class="text-[10.5px] font-semibold text-gray-400">{{ t('account.order_total') }}</small>
                                <b class="price text-[13.5px] text-ink">{{ formatPrice(order.grand_total, order.currency || store.currency_symbol) }}</b>
                            </div>
                        </div>

                        <p class="mt-4 flex items-start gap-2 rounded-xl border border-amber-100 bg-amber-50 px-4 py-3 text-[12px] font-semibold leading-relaxed text-amber-700">
                            <Icon name="shield" :size="16" class="mt-0.5 shrink-0" />
                            {{ t('checkout.failed_desc') }}
                        </p>

                        <div class="mt-5 flex flex-col gap-2.5 sm:flex-row">
                            <button type="button" class="btn-primary flex-1 !py-3" :disabled="paying" @click="retry">
                                <Icon :name="paying ? 'loader' : 'refresh'" :size="18" :class="paying ? 'animate-spin' : ''" />
                                {{ t('checkout.retry_payment') }}
                            </button>
                            <Link :href="url.catalog" class="btn-secondary flex-1 !py-3">
                                {{ t('common.continue_shopping') }}
                            </Link>
                        </div>
                    </div>
                </div>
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

const { t, url, store } = useStore();
const paying = ref(false);

function retry() {
    if (paying.value) return;

    paying.value = true;

    router.post(url.payOrder(props.order.number), {}, {
        onFinish: () => (paying.value = false),
    });
}
</script>
