<template>
    <div class="flex items-center gap-1.5" :dir="'ltr'">
        <div class="flex items-center gap-0.5">
            <Icon
                v-for="star in 5"
                :key="star"
                name="star"
                filled
                :size="size"
                :class="star <= Math.round(rating) ? 'text-amber-400' : 'text-gray-200'"
            />
        </div>
        <span v-if="showValue" class="text-[11px] font-bold text-gray-500">{{ Number(rating).toFixed(1) }}</span>
        <span v-if="count !== null && count !== undefined" class="text-[11px] text-gray-400">({{ count }})</span>
    </div>
</template>

<script setup>
import Icon from './Icon.vue';

defineProps({
    rating: { type: [Number, String], default: 0 },
    count: { type: [Number, String], default: null },
    size: { type: Number, default: 13 },
    showValue: { type: Boolean, default: true },
});
</script>
