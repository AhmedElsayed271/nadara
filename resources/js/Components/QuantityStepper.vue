<template>
    <div class="inline-flex items-stretch overflow-hidden rounded-xl border border-line bg-white">
        <button
            type="button"
            class="grid w-9 place-items-center text-gray-500 transition hover:bg-gray-50 hover:text-primary-600 disabled:opacity-40"
            :disabled="modelValue <= min"
            @click="decrement"
        >
            <Icon name="minus" :size="15" />
        </button>
        <input
            :value="modelValue"
            type="number"
            :min="min"
            :max="max"
            class="w-12 border-x border-line bg-white py-2 text-center text-sm font-bold text-ink focus:outline-none"
            @input="$emit('update:modelValue', clamp(Number($event.target.value)))"
        />
        <button
            type="button"
            class="grid w-9 place-items-center text-gray-500 transition hover:bg-gray-50 hover:text-primary-600 disabled:opacity-40"
            :disabled="modelValue >= max"
            @click="increment"
        >
            <Icon name="plus" :size="15" />
        </button>
    </div>
</template>

<script setup>
import Icon from './Icon.vue';

const props = defineProps({
    modelValue: { type: Number, default: 1 },
    min: { type: Number, default: 1 },
    max: { type: Number, default: 99 },
});

const emit = defineEmits(['update:modelValue']);

function clamp(value) {
    if (Number.isNaN(value)) return props.min;
    return Math.min(props.max, Math.max(props.min, value));
}

function increment() {
    emit('update:modelValue', clamp(props.modelValue + 1));
}

function decrement() {
    emit('update:modelValue', clamp(props.modelValue - 1));
}
</script>
