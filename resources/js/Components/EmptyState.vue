<template>
    <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-line bg-white px-6 py-14 text-center">
        <span class="mb-4 grid h-16 w-16 place-items-center rounded-2xl bg-primary-50 text-primary-500">
            <Icon :name="icon" :size="30" />
        </span>
        <h3 class="text-base font-extrabold text-ink">{{ title }}</h3>
        <p v-if="description" class="mt-1 max-w-sm text-sm text-muted">{{ description }}</p>
        <div v-if="$slots.default" class="mt-5">
            <slot />
        </div>
    </div>
</template>

<script setup>
import Icon from './Icon.vue';

defineProps({
    icon: { type: String, default: 'package' },
    title: { type: String, required: true },
    description: { type: String, default: '' },
});
</script>
