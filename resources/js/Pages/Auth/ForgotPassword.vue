<template>
    <AuthLayout>
        <div class="mb-6">
            <h1 class="text-2xl font-black tracking-tight text-ink">{{ t('auth.forgot_title') }}</h1>
            <p class="mt-1.5 text-[13px] text-muted">{{ t('auth.forgot_subtitle') }}</p>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label class="label">{{ t('auth.email') }}</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 start-3 grid place-items-center text-gray-400"><Icon name="mail" :size="17" /></span>
                    <input v-model="form.email" type="email" dir="ltr" class="input ps-10" autocomplete="email" autofocus />
                </div>
                <p v-if="form.errors.email" class="mt-1 text-[11px] font-bold text-red-500">{{ form.errors.email }}</p>
            </div>

            <button type="submit" class="btn-primary w-full !py-3" :disabled="form.processing">
                <Icon :name="form.processing ? 'loader' : 'mail'" :size="18" :class="form.processing ? 'animate-spin' : ''" />
                {{ t('auth.send_reset') }}
            </button>
        </form>

        <p class="mt-6 text-center text-[12.5px] font-semibold text-gray-500">
            <Link :href="url.login" class="font-extrabold text-primary-600 hover:underline">{{ t('common.back') }}</Link>
        </p>
    </AuthLayout>
</template>

<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import Icon from '../../Components/Icon.vue';
import { useStore } from '../../lib/store';

const { t, url } = useStore();

const form = useForm({
    email: '',
});

function submit() {
    form.post(url.sendReset);
}
</script>
