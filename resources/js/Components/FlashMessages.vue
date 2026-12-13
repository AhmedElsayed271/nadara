<template>
    <div class="pointer-events-none fixed inset-x-0 top-4 z-[100] flex flex-col items-center gap-2 px-4">
        <TransitionGroup
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="-translate-y-3 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="-translate-y-2 opacity-0"
        >
            <div
                v-for="item in items"
                :key="item.id"
                class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-2xl border px-4 py-3 shadow-float"
                :class="item.type === 'error' ? 'border-red-100 bg-red-50 text-red-700' : 'border-emerald-100 bg-emerald-50 text-emerald-700'"
            >
                <Icon :name="item.type === 'error' ? 'alert-circle' : 'check-circle'" :size="20" class="mt-0.5 shrink-0" />
                <p class="flex-1 text-sm font-bold leading-snug">{{ item.message }}</p>
                <button type="button" class="text-current/60 hover:text-current" @click="dismiss(item.id)">
                    <Icon name="x" :size="16" />
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>

<script setup>
import { watch, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Icon from './Icon.vue';

const page = usePage();
const items = ref([]);
let counter = 0;

function push(message, type) {
    if (!message) return;

    const id = ++counter;
    items.value.push({ id, message, type });
    setTimeout(() => dismiss(id), 4500);
}

function dismiss(id) {
    items.value = items.value.filter((item) => item.id !== id);
}

watch(
    () => page.props.flash,
    (flash) => {
        if (!flash) return;
        push(flash.success, 'success');
        push(flash.error, 'error');
        push(flash.status, 'success');
    },
    { immediate: true, deep: true }
);
</script>
