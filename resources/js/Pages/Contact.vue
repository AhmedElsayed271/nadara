<template>
    <StorefrontLayout>
        <div class="container-page pt-6">
            <nav class="mb-4 flex items-center gap-1.5 text-[12px] font-semibold text-gray-400">
                <Link :href="url.home" class="transition hover:text-primary-600">{{ t('catalog.home') }}</Link>
                <Icon name="chevron-left" :size="13" class="rtl:rotate-180" />
                <span class="text-ink">{{ t('footer.contact') }}</span>
            </nav>

            <div class="grid gap-5 lg:grid-cols-2">
                <div class="card p-6">
                    <span class="badge-primary">{{ t('footer.customer_service') }}</span>
                    <h1 class="mt-3 text-2xl font-black text-ink">{{ t('footer.contact') }}</h1>
                    <p class="mt-2 text-[13px] leading-relaxed text-muted">{{ t('footer.about_text') }}</p>

                    <ul class="mt-5 space-y-3">
                        <li v-if="store.contact_phone" class="flex items-center gap-3 rounded-xl border border-line p-3">
                            <span class="grid h-10 w-10 place-items-center rounded-lg bg-primary-50 text-primary-600"><Icon name="phone" :size="18" /></span>
                            <span><small class="block text-[10px] font-semibold text-gray-400">{{ t('checkout.phone') }}</small><b class="text-[13px] text-ink" dir="ltr">{{ store.contact_phone }}</b></span>
                        </li>
                        <li v-if="store.contact_email" class="flex items-center gap-3 rounded-xl border border-line p-3">
                            <span class="grid h-10 w-10 place-items-center rounded-lg bg-primary-50 text-primary-600"><Icon name="mail" :size="18" /></span>
                            <span><small class="block text-[10px] font-semibold text-gray-400">{{ t('checkout.email') }}</small><b class="text-[13px] text-ink">{{ store.contact_email }}</b></span>
                        </li>
                        <li v-if="store.address" class="flex items-center gap-3 rounded-xl border border-line p-3">
                            <span class="grid h-10 w-10 place-items-center rounded-lg bg-primary-50 text-primary-600"><Icon name="map-pin" :size="18" /></span>
                            <span><small class="block text-[10px] font-semibold text-gray-400">{{ t('checkout.country') }}</small><b class="text-[13px] text-ink">{{ store.address }}</b></span>
                        </li>
                    </ul>
                </div>

                <div class="card p-6">
                    <h2 class="text-lg font-extrabold text-ink">{{ t('footer.newsletter') }}</h2>
                    <p class="mt-1 text-[12.5px] text-muted">{{ t('home.hero_subtitle') }}</p>

                    <form class="mt-4 space-y-3" @submit.prevent>
                        <div>
                            <label class="label">{{ t('auth.name') }}</label>
                            <input type="text" class="input" />
                        </div>
                        <div>
                            <label class="label">{{ t('auth.email') }}</label>
                            <input type="email" dir="ltr" class="input" />
                        </div>
                        <div>
                            <label class="label">{{ t('checkout.notes') }}</label>
                            <textarea rows="4" class="input resize-none"></textarea>
                        </div>
                        <button type="submit" class="btn-primary w-full !py-2.5">{{ t('footer.subscribe') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </StorefrontLayout>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import StorefrontLayout from '../Layouts/StorefrontLayout.vue';
import Icon from '../Components/Icon.vue';
import { useStore } from '../lib/store';

const { t, url, store } = useStore();
</script>
