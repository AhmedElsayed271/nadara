<template>
    <StorefrontLayout>
        <div class="container-page pt-6">
            <nav class="mb-4 flex items-center gap-1.5 text-[12px] font-semibold text-gray-400">
                <Link :href="url.home" class="transition hover:text-primary-600">{{ t('catalog.home') }}</Link>
                <Icon name="chevron-left" :size="13" class="rtl:rotate-180" />
                <Link :href="url.cart" class="transition hover:text-primary-600">{{ t('cart.title') }}</Link>
                <Icon name="chevron-left" :size="13" class="rtl:rotate-180" />
                <span class="text-ink">{{ t('checkout.title') }}</span>
            </nav>

            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-black tracking-tight text-ink">{{ t('checkout.title') }}</h1>
                <div class="hidden items-center gap-1.5 text-[11px] font-bold sm:flex">
                    <span v-for="(step, index) in steps" :key="step" class="flex items-center gap-1.5">
                        <span class="grid h-5 w-5 place-items-center rounded-full text-[10px]" :class="index === 0 ? 'bg-primary-600 text-white' : 'bg-primary-50 text-primary-600'">{{ index + 1 }}</span>
                        <span :class="index === 0 ? 'text-ink' : 'text-gray-400'">{{ step }}</span>
                        <Icon v-if="index < steps.length - 1" name="chevron-left" :size="12" class="text-gray-300 rtl:rotate-180" />
                    </span>
                </div>
            </div>

            <form class="grid gap-5 lg:grid-cols-[1fr_380px]" @submit.prevent="submit">
                <div class="space-y-4">
                    <!-- Contact -->
                    <section class="card p-5">
                        <div class="mb-4 flex items-center gap-2.5">
                            <span class="grid h-8 w-8 place-items-center rounded-lg bg-primary-50 text-primary-600"><Icon name="user" :size="17" /></span>
                            <h2 class="text-[15px] font-extrabold text-ink">{{ t('checkout.contact') }}</h2>
                        </div>

                        <div class="grid gap-3.5 sm:grid-cols-2">
                            <div>
                                <label class="label">{{ t('checkout.first_name') }}</label>
                                <input v-model="form.first_name" type="text" class="input" autocomplete="given-name" />
                                <p v-if="form.errors.first_name" class="mt-1 text-[11px] font-bold text-red-500">{{ form.errors.first_name }}</p>
                            </div>
                            <div>
                                <label class="label">{{ t('checkout.last_name') }}</label>
                                <input v-model="form.last_name" type="text" class="input" autocomplete="family-name" />
                                <p v-if="form.errors.last_name" class="mt-1 text-[11px] font-bold text-red-500">{{ form.errors.last_name }}</p>
                            </div>
                            <div>
                                <label class="label">{{ t('checkout.phone') }}</label>
                                <input v-model="form.phone" type="tel" dir="ltr" class="input" autocomplete="tel" placeholder="01xxxxxxxxx" />
                                <p v-if="form.errors.phone" class="mt-1 text-[11px] font-bold text-red-500">{{ form.errors.phone }}</p>
                            </div>
                            <div>
                                <label class="label">{{ t('checkout.email') }} <span class="font-normal text-gray-400">({{ t('common.optional') }})</span></label>
                                <input v-model="form.email" type="email" dir="ltr" class="input" autocomplete="email" />
                                <p v-if="form.errors.email" class="mt-1 text-[11px] font-bold text-red-500">{{ form.errors.email }}</p>
                            </div>
                        </div>

                        <div v-if="!authUser" class="mt-3 flex flex-wrap items-center gap-1.5 rounded-xl bg-canvas px-3 py-2.5 text-[11.5px] font-semibold text-gray-500">
                            {{ t('checkout.guest_note') }}
                            <Link :href="url.login" class="font-bold text-primary-600 hover:underline">{{ t('checkout.login_link') }}</Link>
                        </div>
                    </section>

                    <!-- Shipping -->
                    <section class="card p-5">
                        <div class="mb-4 flex items-center gap-2.5">
                            <span class="grid h-8 w-8 place-items-center rounded-lg bg-primary-50 text-primary-600"><Icon name="truck" :size="17" /></span>
                            <div>
                                <h2 class="text-[15px] font-extrabold text-ink">{{ t('checkout.shipping') }}</h2>
                                <p class="text-[11px] text-muted">{{ t('checkout.shipping_desc') }}</p>
                            </div>
                        </div>

                        <div v-if="addresses.length" class="mb-4 flex gap-2 overflow-x-auto pb-1 no-scrollbar">
                            <button
                                v-for="address in addresses"
                                :key="address.id"
                                type="button"
                                class="flex min-w-[190px] flex-col rounded-xl border px-3 py-2.5 text-start transition"
                                :class="selectedAddress === address.id ? 'border-primary-500 bg-primary-50' : 'border-line bg-white hover:border-primary-200'"
                                @click="useAddress(address)"
                            >
                                <span class="flex items-center gap-1.5 text-[11px] font-extrabold text-ink">
                                    <Icon name="map-pin" :size="13" class="text-primary-600" />
                                    {{ address.label || address.city }}
                                    <span v-if="address.is_default" class="badge-primary !px-1.5 !py-0 !text-[9px]">{{ t('common.default') }}</span>
                                </span>
                                <span class="mt-1 line-clamp-2 text-[10.5px] leading-snug text-gray-500">{{ address.line }}</span>
                            </button>
                        </div>

                        <div class="grid gap-3.5 sm:grid-cols-2">
                            <div>
                                <label class="label">{{ t('checkout.country') }}</label>
                                <input v-model="form.country" type="text" class="input" />
                            </div>
                            <div>
                                <label class="label">{{ t('checkout.city') }}</label>
                                <input v-model="form.city" type="text" class="input" />
                                <p v-if="form.errors.city" class="mt-1 text-[11px] font-bold text-red-500">{{ form.errors.city }}</p>
                            </div>
                            <div>
                                <label class="label">{{ t('checkout.area') }}</label>
                                <input v-model="form.area" type="text" class="input" />
                            </div>
                            <div>
                                <label class="label">{{ t('checkout.street') }}</label>
                                <input v-model="form.street" type="text" class="input" />
                                <p v-if="form.errors.street" class="mt-1 text-[11px] font-bold text-red-500">{{ form.errors.street }}</p>
                            </div>
                            <div>
                                <label class="label">{{ t('checkout.building') }}</label>
                                <input v-model="form.building" type="text" class="input" />
                            </div>
                            <div>
                                <label class="label">{{ t('checkout.apartment') }}</label>
                                <input v-model="form.apartment" type="text" class="input" />
                            </div>
                            <div>
                                <label class="label">{{ t('checkout.postal_code') }} <span class="font-normal text-gray-400">({{ t('common.optional') }})</span></label>
                                <input v-model="form.postal_code" type="text" dir="ltr" class="input" />
                            </div>
                            <div class="sm:col-span-2">
                                <label class="label">{{ t('checkout.notes') }}</label>
                                <textarea v-model="form.notes" rows="2" class="input resize-none" :placeholder="t('checkout.notes_placeholder')"></textarea>
                            </div>
                        </div>

                        <label v-if="authUser" class="mt-3.5 flex cursor-pointer items-center gap-2.5 text-[12px] font-semibold text-gray-600">
                            <input v-model="form.save_address" type="checkbox" class="h-4 w-4 rounded border-line text-primary-600 focus:ring-primary-300" />
                            {{ t('checkout.save_address') }}
                        </label>
                    </section>

                    <!-- Payment -->
                    <section class="card p-5">
                        <div class="mb-4 flex items-center gap-2.5">
                            <span class="grid h-8 w-8 place-items-center rounded-lg bg-primary-50 text-primary-600"><Icon name="credit-card" :size="17" /></span>
                            <h2 class="text-[15px] font-extrabold text-ink">{{ t('checkout.payment') }}</h2>
                        </div>

                        <div v-if="gateways.length" class="grid gap-2.5 sm:grid-cols-2">
                            <label
                                v-for="gateway in gateways"
                                :key="gateway.name"
                                class="flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition"
                                :class="form.payment_method === gateway.name ? 'border-primary-500 bg-primary-50 ring-1 ring-primary-200' : 'border-line bg-white hover:border-primary-200'"
                            >
                                <input v-model="form.payment_method" type="radio" :value="gateway.name" class="mt-0.5 h-4 w-4 text-primary-600 focus:ring-primary-300" />
                                <span class="flex flex-col">
                                    <b class="flex items-center gap-1.5 text-[12.5px] font-extrabold text-ink">
                                        <Icon :name="gateway.name === 'cod' ? 'truck' : 'credit-card'" :size="15" class="text-primary-600" />
                                        {{ gateway.label }}
                                    </b>
                                    <small class="mt-0.5 text-[10.5px] leading-snug text-gray-500">
                                        {{ t('checkout.payment_' + gateway.name + '_desc') }}
                                    </small>
                                </span>
                            </label>
                        </div>

                        <p v-else class="flex items-center gap-2 rounded-xl bg-amber-50 px-3 py-2.5 text-[12px] font-bold text-amber-700">
                            <Icon name="alert-circle" :size="16" />
                            {{ t('checkout.no_gateway') }}
                        </p>

                        <p v-if="form.errors.payment_method" class="mt-2 text-[11px] font-bold text-red-500">{{ form.errors.payment_method }}</p>
                    </section>
                </div>

                <!-- Summary -->
                <aside class="lg:sticky lg:top-24 lg:self-start">
                    <div class="card p-5">
                        <div class="mb-4 flex items-center justify-between">
                            <h2 class="text-base font-extrabold text-ink">{{ t('checkout.summary') }}</h2>
                            <span class="text-[11px] font-bold text-gray-400">{{ t('checkout.items_count', { count: cart.count }) }}</span>
                        </div>

                        <div class="mb-4 max-h-64 space-y-2.5 overflow-y-auto pe-1">
                            <div v-for="item in cart.items" :key="item.id" class="flex items-center gap-2.5">
                                <span class="relative grid h-12 w-12 shrink-0 place-items-center overflow-hidden rounded-lg bg-gray-50">
                                    <img v-if="item.product.image" :src="item.product.image" :alt="item.product.title" class="h-full w-full object-cover" />
                                    <Icon v-else name="package" :size="18" class="text-gray-400" />
                                    <span class="absolute -end-1 -top-1 grid h-4 min-w-4 place-items-center rounded-full bg-primary-600 px-1 text-[9px] font-extrabold text-white">{{ item.quantity }}</span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <b class="block truncate text-[11.5px] font-bold text-ink">{{ item.product.title }}</b>
                                    <small class="text-[10px] font-semibold text-gray-400">{{ formatPrice(item.unit_price, store.currency_symbol) }}</small>
                                </span>
                                <span class="price text-[11.5px] text-ink">{{ formatPrice(item.line_total, store.currency_symbol) }}</span>
                            </div>
                        </div>

                        <dl class="space-y-2.5 border-t border-line pt-4 text-[13px]">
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

                        <button type="submit" class="btn-primary mt-4 w-full !py-3" :disabled="form.processing || !gateways.length">
                            <Icon :name="form.processing ? 'loader' : 'check-circle'" :size="18" :class="form.processing ? 'animate-spin' : ''" />
                            {{ form.processing ? t('checkout.processing') : t('checkout.place_order') }}
                        </button>

                        <p class="mt-3 text-center text-[10px] leading-relaxed text-gray-400">
                            {{ t('checkout.terms') }}
                        </p>
                    </div>

                    <div class="card mt-3 flex items-center justify-center gap-1.5 p-3 text-[10.5px] font-bold text-gray-500">
                        <Icon name="shield" :size="14" class="text-emerald-500" />
                        {{ t('home.trust_secure_desc') }}
                    </div>
                </aside>
            </form>
        </div>
    </StorefrontLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import StorefrontLayout from '../../Layouts/StorefrontLayout.vue';
import Icon from '../../Components/Icon.vue';
import { formatPrice, useStore } from '../../lib/store';

const props = defineProps({
    cart: { type: Object, required: true },
    gateways: { type: Array, default: () => [] },
    defaultGateway: { type: String, default: null },
    addresses: { type: Array, default: () => [] },
    customer: { type: Object, default: null },
});

const { t, url, store, authUser } = useStore();

const steps = computed(() => [t('checkout.contact'), t('checkout.shipping'), t('checkout.payment')]);

const selectedAddress = ref(null);

const form = useForm({
    first_name: props.customer?.name?.split(' ')?.[0] || '',
    last_name: props.customer?.name?.split(' ')?.slice(1).join(' ') || '',
    phone: props.customer?.phone || '',
    email: props.customer?.email || '',
    country: 'Egypt',
    city: '',
    area: '',
    street: '',
    building: '',
    apartment: '',
    postal_code: '',
    notes: '',
    payment_method: props.defaultGateway || props.gateways?.[0]?.name || 'cod',
    save_address: false,
});

function useAddress(address) {
    selectedAddress.value = address.id;
    form.first_name = address.first_name || '';
    form.last_name = address.last_name || '';
    form.phone = address.phone || form.phone;
    form.email = address.email || form.email;
    form.country = address.country || 'Egypt';
    form.city = address.city || '';
    form.area = address.area || '';
    form.street = address.street || '';
    form.building = address.building || '';
    form.apartment = address.apartment || '';
    form.postal_code = address.postal_code || '';
}

function submit() {
    form.post(url.checkout, {
        onError: () => window.scrollTo({ top: 0, behavior: 'smooth' }),
    });
}
</script>
