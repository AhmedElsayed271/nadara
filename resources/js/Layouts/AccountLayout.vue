<template>
    <StorefrontLayout>
        <div class="container-page pt-6">
            <div class="mb-5">
                <p class="text-[11px] font-bold uppercase tracking-wide text-primary-600">{{ t('account.title') }}</p>
                <h1 class="mt-1 text-2xl font-black tracking-tight text-ink">{{ title }}</h1>
                <p v-if="subtitle" class="mt-1 text-[13px] text-muted">{{ subtitle }}</p>
            </div>

            <div class="grid gap-5 lg:grid-cols-[230px_1fr]">
                <aside class="lg:sticky lg:top-24 lg:self-start">
                    <div class="card p-2.5">
                        <div class="mb-1 flex items-center gap-2.5 border-b border-line px-2.5 pb-3">
                            <span class="grid h-9 w-9 place-items-center rounded-full bg-primary-600 text-sm font-black text-white">
                                {{ initials }}
                            </span>
                            <span class="min-w-0 flex-1">
                                <b class="block truncate text-[12.5px] font-extrabold text-ink">{{ authUser?.name }}</b>
                                <small class="block truncate text-[10.5px] text-gray-400">{{ authUser?.email || authUser?.phone }}</small>
                            </span>
                        </div>
                        <AccountNav />
                    </div>
                </aside>

                <div class="min-w-0">
                    <slot />
                </div>
            </div>
        </div>
    </StorefrontLayout>
</template>

<script setup>
import { computed } from 'vue';
import StorefrontLayout from './StorefrontLayout.vue';
import AccountNav from '../Components/AccountNav.vue';
import { useStore } from '../lib/store';

defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
});

const { t, authUser } = useStore();

const initials = computed(() => {
    return String(authUser.value?.name || '')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0])
        .join('')
        .toUpperCase();
});
</script>
