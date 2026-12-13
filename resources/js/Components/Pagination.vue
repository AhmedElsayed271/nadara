<template>
    <div v-if="paginator && paginator.last_page > 1" class="flex flex-col items-center justify-between gap-3 sm:flex-row">
        <p v-if="paginator.total" class="text-xs font-semibold text-muted">
            {{ t('catalog.showing', { from: paginator.from, to: paginator.to, total: paginator.total }) }}
        </p>

        <div class="flex flex-wrap items-center gap-1.5">
            <template v-for="(link, index) in paginator.links" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="grid h-9 min-w-9 place-items-center rounded-lg border px-3 text-xs font-bold transition"
                    :class="link.active ? 'border-primary-600 bg-primary-600 text-white' : 'border-line bg-white text-gray-600 hover:border-primary-300 hover:text-primary-600'"
                    v-html="label(link)"
                />
                <span
                    v-else
                    class="grid h-9 min-w-9 place-items-center rounded-lg border border-line bg-gray-50 px-3 text-xs font-bold text-gray-300"
                    v-html="label(link)"
                />
            </template>
        </div>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import { useStore } from '../lib/store';

defineProps({
    paginator: { type: Object, default: null },
});

const { t } = useStore();

function label(link) {
    const raw = String(link.label || '')
        .replace(/&laquo;|&raquo;|&lsaquo;|&rsaquo;/g, '')
        .replace(/&amp;/g, '&')
        .trim();

    if (!raw) return '';

    if (/previous/i.test(raw)) return t('common.previous');
    if (/next/i.test(raw)) return t('common.next');

    return raw;
}
</script>
