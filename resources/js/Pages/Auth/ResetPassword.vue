<template>
    <AuthLayout>
        <div class="mb-6">
            <h1 class="text-2xl font-black tracking-tight text-ink">{{ t('auth.reset_title') }}</h1>
            <p class="mt-1.5 text-[13px] text-muted">{{ t('auth.forgot_subtitle') }}</p>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label class="label">{{ t('auth.email') }}</label>
                <input v-model="form.email" type="email" dir="ltr" class="input" autocomplete="email" />
                <p v-if="form.errors.email" class="mt-1 text-[11px] font-bold text-red-500">{{ form.errors.email }}</p>
            </div>

            <div>
                <label class="label">{{ t('auth.new_password') }}</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 start-3 grid place-items-center text-gray-400"><Icon name="lock" :size="17" /></span>
                    <input v-model="form.password" :type="showPassword ? 'text' : 'password'" class="input ps-10 pe-10" autocomplete="new-password" autofocus />
                    <button type="button" class="absolute inset-y-0 end-2 grid w-8 place-items-center text-gray-400 hover:text-gray-600" @click="showPassword = !showPassword">
                        <Icon name="eye" :size="17" />
                    </button>
                </div>
                <p v-if="form.errors.password" class="mt-1 text-[11px] font-bold text-red-500">{{ form.errors.password }}</p>
            </div>

            <div>
                <label class="label">{{ t('auth.password_confirm') }}</label>
                <input v-model="form.password_confirmation" :type="showPassword ? 'text' : 'password'" class="input" autocomplete="new-password" />
            </div>

            <button type="submit" class="btn-primary w-full !py-3" :disabled="form.processing">
                <Icon :name="form.processing ? 'loader' : 'lock'" :size="18" :class="form.processing ? 'animate-spin' : ''" />
                {{ t('auth.reset_button') }}
            </button>
        </form>

        <p class="mt-6 text-center text-[12.5px] font-semibold text-gray-500">
            <Link :href="url.login" class="font-extrabold text-primary-600 hover:underline">{{ t('common.back') }}</Link>
        </p>
    </AuthLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import Icon from '../../Components/Icon.vue';
import { useStore } from '../../lib/store';

const props = defineProps({
    token: { type: String, required: true },
    email: { type: String, default: '' },
});

const { t, url } = useStore();
const showPassword = ref(false);

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post(url.resetPassword, {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>
