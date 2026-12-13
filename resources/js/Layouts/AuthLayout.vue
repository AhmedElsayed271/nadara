<template>
    <div class="flex min-h-screen bg-canvas">
        <FlashMessages />

        <!-- Visual panel -->
        <div class="relative hidden w-[46%] overflow-hidden bg-gradient-to-br from-indigo-900 via-indigo-700 to-violet-800 p-12 text-white lg:flex lg:flex-col">
            <div class="pointer-events-none absolute -start-24 top-1/4 h-96 w-96 rounded-full bg-white/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -end-20 bottom-0 h-80 w-80 rounded-full bg-amber-400/20 blur-3xl"></div>

            <Link :href="url.home" class="relative flex items-center gap-3">
                <span class="grid h-12 w-12 place-items-center rounded-2xl bg-white text-indigo-700 shadow-xl">
                    <Icon name="bag" :size="25" />
                </span>
                <span class="flex flex-col leading-none">
                    <span class="text-2xl font-black">{{ t('brand') }}</span>
                    <span class="mt-1 text-[10px] font-bold uppercase tracking-[3px] text-indigo-200">Nadara</span>
                </span>
            </Link>

            <div class="relative my-auto max-w-md">
                <span class="mb-5 inline-flex items-center gap-2 rounded-full bg-white/10 px-3.5 py-1.5 text-[11.5px] font-bold ring-1 ring-white/15">
                    <Icon name="sparkles" :size="14" class="text-amber-300" />
                    {{ t('home.hero_eyebrow') }}
                </span>
                <h1 class="text-4xl font-black leading-tight tracking-tight">
                    {{ t('home.hero_title') }}
                </h1>
                <p class="mt-4 text-sm leading-relaxed text-indigo-100">
                    {{ t('home.hero_subtitle') }}
                </p>

                <div class="mt-8 flex flex-wrap gap-x-6 gap-y-3">
                    <span v-for="feature in ['trust_secure', 'trust_shipping', 'trust_returns']" :key="feature" class="flex items-center gap-2 text-xs font-semibold text-indigo-100">
                        <Icon name="check-circle" :size="16" class="text-emerald-300" />
                        {{ t('home.' + feature) }}
                    </span>
                </div>
            </div>

            <p class="relative text-[11px] text-indigo-200/70">© {{ new Date().getFullYear() }} {{ t('brand') }}</p>
        </div>

        <!-- Form panel -->
        <div class="flex w-full flex-col lg:w-[54%]">
            <div class="flex items-center justify-between p-5 lg:justify-end">
                <Link :href="url.home" class="flex items-center gap-2 lg:hidden">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-indigo-600 text-white">
                        <Icon name="bag" :size="19" />
                    </span>
                    <b class="text-lg font-black text-ink">{{ t('brand') }}</b>
                </Link>
                <Link :href="url.home" class="flex items-center gap-1.5 text-xs font-bold text-gray-500 hover:text-primary-600">
                    <Icon name="home" :size="15" />
                    {{ t('common.home') }}
                </Link>
            </div>

            <div class="flex flex-1 items-center justify-center px-5 pb-12 sm:px-10">
                <div class="w-full max-w-md">
                    <slot />
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from '../Components/Icon.vue';
import FlashMessages from '../Components/FlashMessages.vue';
import { useStore } from '../lib/store';

const { t, url } = useStore();
</script>
