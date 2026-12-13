<template>
    <nav class="flex gap-1.5 overflow-x-auto pb-1 lg:flex-col lg:overflow-visible lg:pb-0">
        <Link
            v-for="item in items"
            :key="item.href"
            :href="item.href"
            class="flex shrink-0 items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold transition"
            :class="isActive(item) ? 'bg-primary-600 text-white shadow-sm' : 'text-gray-600 hover:bg-white hover:text-primary-600'"
        >
            <Icon :name="item.icon" :size="18" />
            <span>{{ item.label }}</span>
            <span v-if="item.count !== undefined" class="ms-auto hidden rounded-full bg-black/10 px-2 py-0.5 text-[10px] lg:inline">
                {{ item.count }}
            </span>
        </Link>

        <button
            type="button"
            class="flex shrink-0 items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-start text-sm font-bold text-gray-500 transition hover:bg-red-50 hover:text-red-600"
            @click="logout"
        >
            <Icon name="logout" :size="18" />
            <span>{{ t('common.logout') }}</span>
        </button>
    </nav>
</template>

<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Icon from './Icon.vue';
import { useStore } from '../lib/store';

const page = usePage();
const { t, url, authUser } = useStore();

const items = computed(() => [
    { label: t('account.overview'), href: url.account, icon: 'home' },
    { label: t('account.orders'), href: url.orders, icon: 'package', count: page.props.ordersCount },
    { label: t('account.addresses'), href: url.addresses, icon: 'map-pin' },
    { label: t('account.profile'), href: url.profile, icon: 'user' },
]);

function isActive(item) {
    if (item.href === url.account) {
        return page.url === url.account || page.url.startsWith(url.orders);
    }

    return page.url.startsWith(item.href);
}

function logout() {
    router.post(url.logout);
}
</script>
