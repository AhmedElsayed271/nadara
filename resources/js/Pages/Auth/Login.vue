<template>
    <AuthLayout>
        <div class="mb-6">
            <h1 class="text-2xl font-black tracking-tight text-ink">{{ t('auth.login_title') }}</h1>
            <p class="mt-1.5 text-[13px] text-muted">{{ t('auth.login_subtitle') }}</p>
        </div>

        <div v-if="status" class="mb-4 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-[12px] font-bold text-emerald-700">
            {{ status }}
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label class="label">{{ t('auth.login_identifier') }}</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 start-3 grid place-items-center text-gray-400"><Icon name="user" :size="17" /></span>
                    <input v-model="form.identifier" type="text" class="input ps-10" autocomplete="username" autofocus />
                </div>
                <p class="mt-1 text-[10.5px] text-gray-400">{{ t('auth.identifier_hint') }}</p>
                <p v-if="form.errors.identifier" class="mt-1 text-[11px] font-bold text-red-500">{{ form.errors.identifier }}</p>
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label class="label">{{ t('auth.password') }}</label>
                    <Link :href="url.forgotPassword" class="mb-1.5 text-[11px] font-bold text-primary-600 hover:underline">{{ t('auth.forgot') }}</Link>
                </div>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 start-3 grid place-items-center text-gray-400"><Icon name="lock" :size="17" /></span>
                    <input v-model="form.password" :type="showPassword ? 'text' : 'password'" class="input ps-10 pe-10" autocomplete="current-password" />
                    <button type="button" class="absolute inset-y-0 end-2 grid w-8 place-items-center text-gray-400 hover:text-gray-600" @click="showPassword = !showPassword">
                        <Icon name="eye" :size="17" />
                    </button>
                </div>
                <p v-if="form.errors.password" class="mt-1 text-[11px] font-bold text-red-500">{{ form.errors.password }}</p>
            </div>

            <label class="flex cursor-pointer items-center gap-2.5 text-[12px] font-semibold text-gray-600">
                <input v-model="form.remember" type="checkbox" class="h-4 w-4 rounded border-line text-primary-600 focus:ring-primary-300" />
                {{ t('auth.remember') }}
            </label>

            <button type="submit" class="btn-primary w-full !py-3" :disabled="form.processing">
                <Icon :name="form.processing ? 'loader' : 'logout'" :size="18" :class="form.processing ? 'animate-spin' : ''" />
                {{ t('auth.login_button') }}
            </button>
        </form>

        <p class="mt-6 text-center text-[12.5px] font-semibold text-gray-500">
            {{ t('auth.no_account') }}
            <Link :href="url.register" class="font-extrabold text-primary-600 hover:underline">{{ t('common.register') }}</Link>
        </p>
    </AuthLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import Icon from '../../Components/Icon.vue';
import { useStore } from '../../lib/store';

defineProps({
    status: { type: String, default: null },
});

const { t, url } = useStore();
const showPassword = ref(false);

const form = useForm({
    identifier: '',
    password: '',
    remember: true,
});

function submit() {
    form.post(url.login, {
        onFinish: () => form.reset('password'),
    });
}
</script>
