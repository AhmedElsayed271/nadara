<template>
    <div class="flex min-h-screen flex-col bg-canvas">
        <FlashMessages />

        <!-- Announcement -->
        <div class="hidden bg-gradient-to-r from-indigo-900 via-indigo-700 to-primary-600 text-indigo-100 sm:block">
            <div class="container-page flex h-9 items-center justify-between gap-4 text-[12px] font-semibold">
                <div class="flex items-center gap-5">
                    <span class="flex items-center gap-1.5">
                        <Icon name="truck" :size="14" />
                        {{ t('common.free_shipping') }} {{ t('common.from') }} {{ formatPrice(store.free_shipping_threshold, store.currency_symbol) }}
                    </span>
                    <span v-if="store.contact_phone" class="flex items-center gap-1.5">
                        <Icon name="phone" :size="14" />
                        <span dir="ltr">{{ store.contact_phone }}</span>
                    </span>
                </div>

                <div class="flex items-center gap-4">
                    <Link :href="url.switchLanguage(locale === 'ar' ? 'en' : 'ar')" class="flex items-center gap-1.5 text-white transition hover:text-amber-300">
                        <Icon name="external" :size="13" />
                        {{ locale === 'ar' ? 'English' : 'العربية' }}
                    </Link>
                </div>
            </div>
        </div>

        <!-- Header -->
        <header class="sticky top-0 z-50 border-b border-line bg-white/95 backdrop-blur">
            <div class="container-page">
                <div class="flex items-center gap-3 py-3 sm:gap-6 sm:py-4">
                    <button type="button" class="grid h-10 w-10 place-items-center rounded-xl text-gray-600 hover:bg-gray-100 lg:hidden" @click="mobileMenu = true">
                        <Icon name="menu" :size="22" />
                    </button>

                    <Link :href="url.home" class="flex shrink-0 items-center gap-2.5">
                        <span class="grid h-11 w-11 place-items-center rounded-2xl bg-gradient-to-br from-indigo-500 to-indigo-800 text-white shadow-lg shadow-indigo-500/30">
                            <Icon name="bag" :size="23" />
                        </span>
                        <span class="hidden flex-col leading-none min-[360px]:flex">
                            <span class="text-[22px] font-black tracking-tight text-ink">{{ t('brand') }}</span>
                            <span class="mt-0.5 text-[9.5px] font-bold uppercase tracking-[2.5px] text-gray-400">Nadara</span>
                        </span>
                    </Link>

                    <form :action="url.search" method="get" class="hidden flex-1 items-center rounded-2xl border border-line bg-gray-50 p-1 transition focus-within:border-primary-300 focus-within:bg-white focus-within:ring-4 focus-within:ring-primary-100 md:flex">
                        <input
                            name="q"
                            type="search"
                            :placeholder="t('common.search_placeholder')"
                            class="min-w-0 flex-1 border-0 bg-transparent px-3.5 py-2 text-sm text-ink outline-none placeholder:text-gray-400"
                        />
                        <button type="submit" class="grid h-10 w-11 place-items-center rounded-xl bg-gradient-to-br from-indigo-500 to-indigo-700 text-white shadow transition hover:brightness-110">
                            <Icon name="search" :size="19" />
                        </button>
                    </form>

                    <div class="ms-auto flex items-center gap-1.5 sm:gap-2">
                        <Link
                            v-if="authUser"
                            :href="url.account"
                            class="flex items-center gap-2 rounded-xl px-2.5 py-2 transition hover:bg-primary-50"
                        >
                            <Icon name="user" :size="21" class="text-gray-600" />
                            <span class="hidden flex-col leading-tight sm:flex">
                                <small class="text-[10px] font-semibold text-gray-400">{{ t('common.account') }}</small>
                                <b class="max-w-[110px] truncate text-[12px] font-bold text-ink">{{ authUser.name }}</b>
                            </span>
                        </Link>
                        <Link
                            v-else
                            :href="url.login"
                            class="flex items-center gap-2 rounded-xl px-2.5 py-2 transition hover:bg-primary-50"
                        >
                            <Icon name="user" :size="21" class="text-gray-600" />
                            <span class="hidden flex-col leading-tight sm:flex">
                                <small class="text-[10px] font-semibold text-gray-400">{{ t('common.account') }}</small>
                                <b class="text-[12px] font-bold text-ink">{{ t('common.login') }}</b>
                            </span>
                        </Link>

                        <Link :href="url.cart" class="relative flex items-center gap-2 rounded-xl bg-primary-50 px-3 py-2.5 text-primary-700 transition hover:bg-primary-100">
                            <Icon name="cart" :size="21" />
                            <span class="hidden text-[12.5px] font-bold sm:inline">{{ t('common.cart') }}</span>
                            <span
                                v-if="cartSummary.count"
                                class="absolute -top-1.5 -end-1.5 grid h-[19px] min-w-[19px] place-items-center rounded-full border-2 border-white bg-red-500 px-1 text-[10px] font-extrabold text-white"
                            >
                                {{ cartSummary.count }}
                            </span>
                        </Link>
                    </div>
                </div>

                <form :action="url.search" method="get" class="flex items-center gap-2 pb-3 md:hidden">
                    <div class="flex flex-1 items-center rounded-xl border border-line bg-gray-50 px-3">
                        <Icon name="search" :size="17" class="text-gray-400" />
                        <input name="q" type="search" :placeholder="t('common.search_placeholder')" class="min-w-0 flex-1 bg-transparent px-2.5 py-2.5 text-sm outline-none" />
                    </div>
                    <button type="submit" class="btn-primary !rounded-xl !px-4 !py-2.5">
                        <Icon name="search" :size="16" />
                    </button>
                </form>
            </div>

            <!-- Nav -->
            <nav class="hidden border-t border-line bg-white lg:block">
                <div class="container-page flex h-12 items-center justify-between gap-4">
                    <div class="flex min-w-0 items-center gap-1">
                        <Link :href="url.catalog" class="rounded-lg px-3 py-1.5 text-[13.5px] font-bold text-gray-700 transition hover:bg-gray-100 hover:text-primary-600">
                            {{ t('common.shop') }}
                        </Link>
                        <Link
                            v-for="category in categories.slice(0, 6)"
                            :key="category.id"
                            :href="url.category(category.slug)"
                            class="whitespace-nowrap rounded-lg px-3 py-1.5 text-[13.5px] font-semibold text-gray-600 transition hover:bg-indigo-50 hover:text-primary-700"
                        >
                            {{ category.name }}
                        </Link>
                        <Link :href="url.deals" class="flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-[13.5px] font-bold text-red-600 transition hover:bg-red-50">
                            <span class="h-1.5 w-1.5 rounded-full bg-red-500 ring-4 ring-red-100"></span>
                            {{ t('common.deals') }}
                        </Link>
                    </div>

                    <div class="flex items-center gap-1.5 text-xs font-semibold text-gray-500">
                        <Icon name="shield" :size="15" class="text-emerald-500" />
                        {{ t('home.trust_secure') }}
                    </div>
                </div>
            </nav>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <!-- Newsletter -->
        <section class="container-page mt-16">
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-indigo-900 px-6 py-8 text-white sm:px-10">
                <div class="pointer-events-none absolute -end-20 -top-24 h-72 w-72 rounded-full bg-indigo-500/30 blur-3xl"></div>
                <div class="relative flex flex-col items-start justify-between gap-6 sm:flex-row sm:items-center">
                    <div class="flex items-center gap-4">
                        <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-white/10 ring-1 ring-white/15">
                            <Icon name="mail" :size="26" />
                        </span>
                        <div>
                            <h3 class="text-lg font-black">{{ t('footer.newsletter') }}</h3>
                            <p class="mt-1 text-xs text-indigo-200">{{ t('home.hero_subtitle') }}</p>
                        </div>
                    </div>

                    <form class="flex w-full max-w-md items-center gap-2 rounded-2xl bg-white/10 p-1.5 ring-1 ring-white/15" @submit.prevent>
                        <input
                            type="email"
                            :placeholder="t('footer.newsletter_placeholder')"
                            class="min-w-0 flex-1 bg-transparent px-3 py-2 text-sm text-white outline-none placeholder:text-indigo-200/70"
                        />
                        <button type="submit" class="rounded-xl bg-white px-4 py-2 text-xs font-extrabold text-indigo-800 transition hover:bg-indigo-50">
                            {{ t('footer.subscribe') }}
                        </button>
                    </form>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="mt-12 border-t border-line bg-white">
            <div class="container-page grid gap-8 py-12 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <Link :href="url.home" class="mb-4 flex items-center gap-2.5">
                        <span class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-br from-indigo-500 to-indigo-800 text-white">
                            <Icon name="bag" :size="21" />
                        </span>
                        <span class="text-xl font-black text-ink">{{ t('brand') }}</span>
                    </Link>
                    <p class="max-w-xs text-[13px] leading-relaxed text-muted">{{ t('footer.about_text') }}</p>
                    <div class="mt-4 flex items-center gap-2">
                        <span v-for="method in ['VISA', 'MC', 'Paymob', 'COD']" :key="method" class="rounded-md border border-line bg-gray-50 px-2 py-1 text-[10px] font-extrabold text-gray-500">
                            {{ method }}
                        </span>
                    </div>
                </div>

                <div>
                    <h4 class="mb-3 text-sm font-extrabold text-ink">{{ t('footer.quick_links') }}</h4>
                    <ul class="space-y-2 text-[13px] text-muted">
                        <li><Link :href="url.catalog" class="hover:text-primary-600">{{ t('common.shop') }}</Link></li>
                        <li><Link :href="url.deals" class="hover:text-primary-600">{{ t('common.deals') }}</Link></li>
                        <li v-for="category in categories.slice(0, 3)" :key="category.id">
                            <Link :href="url.category(category.slug)" class="hover:text-primary-600">{{ category.name }}</Link>
                        </li>
                    </ul>
                </div>

                <div>
                    <h4 class="mb-3 text-sm font-extrabold text-ink">{{ t('footer.customer_service') }}</h4>
                    <ul class="space-y-2 text-[13px] text-muted">
                        <li><Link :href="url.switchLanguage(locale)" class="hover:text-primary-600">{{ t('footer.contact') }}</Link></li>
                        <li><a href="#" class="hover:text-primary-600">{{ t('footer.returns') }}</a></li>
                        <li><a href="#" class="hover:text-primary-600">{{ t('footer.terms') }}</a></li>
                        <li><a href="#" class="hover:text-primary-600">{{ t('footer.privacy') }}</a></li>
                        <li><a href="#" class="hover:text-primary-600">{{ t('footer.faq') }}</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="mb-3 text-sm font-extrabold text-ink">{{ t('footer.contact') }}</h4>
                    <ul class="space-y-2.5 text-[13px] text-muted">
                        <li v-if="store.contact_phone" class="flex items-center gap-2">
                            <Icon name="phone" :size="15" class="text-primary-500" />
                            <span dir="ltr">{{ store.contact_phone }}</span>
                        </li>
                        <li v-if="store.contact_email" class="flex items-center gap-2">
                            <Icon name="mail" :size="15" class="text-primary-500" />
                            <span>{{ store.contact_email }}</span>
                        </li>
                        <li v-if="store.address" class="flex items-center gap-2">
                            <Icon name="map-pin" :size="15" class="text-primary-500" />
                            <span>{{ store.address }}</span>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-line">
                <div class="container-page flex flex-col items-center justify-between gap-2 py-4 text-[11.5px] text-gray-400 sm:flex-row">
                    <p>© {{ new Date().getFullYear() }} {{ t('brand') }} — {{ t('footer.rights') }}</p>
                    <p>{{ t('footer.payment_methods') }}: Visa, Mastercard, Wallet, {{ t('checkout.payment_cod') }}</p>
                </div>
            </div>
        </footer>

        <!-- Mobile drawer -->
        <div v-if="mobileMenu" class="fixed inset-0 z-[80] lg:hidden">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="mobileMenu = false"></div>
            <div class="absolute inset-y-0 start-0 w-[86%] max-w-sm overflow-y-auto bg-white p-5 shadow-2xl">
                <div class="mb-5 flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-indigo-600 text-white">
                            <Icon name="bag" :size="19" />
                        </span>
                        <b class="text-lg font-black">{{ t('brand') }}</b>
                    </span>
                    <button type="button" class="grid h-9 w-9 place-items-center rounded-lg text-gray-500 hover:bg-gray-100" @click="mobileMenu = false">
                        <Icon name="x" :size="20" />
                    </button>
                </div>

                <div class="space-y-1">
                    <Link :href="url.catalog" class="block rounded-xl px-3 py-2.5 text-sm font-bold text-gray-700 hover:bg-gray-50">
                        {{ t('common.shop') }}
                    </Link>
                    <Link
                        v-for="category in categories"
                        :key="category.id"
                        :href="url.category(category.slug)"
                        class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-semibold text-gray-600 hover:bg-indigo-50 hover:text-primary-700"
                    >
                        {{ category.name }}
                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] text-gray-500">{{ category.products_count }}</span>
                    </Link>
                    <Link :href="url.deals" class="block rounded-xl px-3 py-2.5 text-sm font-bold text-red-600 hover:bg-red-50">
                        {{ t('common.deals') }}
                    </Link>
                </div>

                <div class="mt-5 space-y-2 border-t border-line pt-5">
                    <Link v-if="authUser" :href="url.account" class="btn-primary w-full">{{ t('common.account') }}</Link>
                    <template v-else>
                        <Link :href="url.login" class="btn-primary w-full">{{ t('common.login') }}</Link>
                        <Link :href="url.register" class="btn-secondary w-full">{{ t('common.register') }}</Link>
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Icon from '../Components/Icon.vue';
import FlashMessages from '../Components/FlashMessages.vue';
import { formatPrice, useStore } from '../lib/store';

const page = usePage();
const { t, url, locale, store, authUser, cartSummary, categories } = useStore();

const mobileMenu = ref(false);

watch(() => page.url, () => (mobileMenu.value = false));
</script>
