<template>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <div v-if="eyebrow" class="mb-1.5 flex items-center gap-2">
                <span class="h-[3px] w-5 rounded-full bg-accent"></span>
                <span class="text-[11.5px] font-bold uppercase tracking-wide text-primary-600">{{ eyebrow }}</span>
            </div>
            <h2 class="text-xl font-black tracking-tight text-ink sm:text-2xl">{{ title }}</h2>
            <p v-if="subtitle" class="mt-1 text-[13px] text-muted">{{ subtitle }}</p>
        </div>

        <Link
            v-if="link && linkLabel"
            :href="link"
            class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border border-line bg-white px-3.5 py-2 text-xs font-bold text-primary-600 transition hover:border-primary-200 hover:bg-primary-50"
        >
            {{ linkLabel }}
            <Icon name="arrow-right" :size="14" class="rtl:rotate-180" />
        </Link>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from './Icon.vue';

defineProps({
    eyebrow: { type: String, default: '' },
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    link: { type: String, default: '' },
    linkLabel: { type: String, default: '' },
});
</script>
