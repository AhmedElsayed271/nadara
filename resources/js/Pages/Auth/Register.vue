<template>
    <AuthLayout>
        <div class="mb-6">
            <h1 class="text-2xl font-black tracking-tight text-ink">{{ t('auth.register_title') }}</h1>
            <p class="mt-1.5 text-[13px] text-muted">{{ t('auth.register_subtitle') }}</p>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label class="label">{{ t('auth.name') }}</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 start-3 grid place-items-center text-gray-400"><Icon name="user" :size="17" /></span>
                    <input v-model="form.name" type="text" class="input ps-10" autocomplete="name" autofocus />
                </div>
                <p v-if="form.errors.name" class="mt-1 text-[11px] font-bold text-red-500">{{ form.errors.name }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">{{ t('auth.email') }}</label>
                    <input v-model="form.email" type="email" dir="ltr" class="input" autocomplete="email" />
                    <p v-if="form.errors.email" class="mt-1 text-[11px] font-bold text-red-500">{{ form.errors.email }}</p>
                </div>
                <div>
                    <label class="label">{{ t('auth.phone') }}</label>
                    <input v-model="form.phone" type="tel" dir="ltr" class="input" autocomplete="tel" placeholder="01xxxxxxxxx" />
                    <p v-if="form.errors.phone" class="mt-1 text-[11px] font-bold text-red-500">{{ form.errors.phone }}</p>
                </div>
            </div>

            <p class="-mt-2 text-[10.5px] text-gray-400">{{ t('auth.identifier_hint') }}</p>

            <div>
                <label class="label">{{ t('auth.password') }}</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 start-3 grid place-items-center text-gray-400"><Icon name="lock" :size="17" /></span>
                    <input v-model="form.password" :type="showPassword ? 'text' : 'password'" class="input ps-10 pe-10" autocomplete="new-password" />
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
                <Icon :name="form.processing ? 'loader' : 'user'" :size="18" :class="form.processing ? 'animate-spin' : ''" />
                {{ t('auth.register_button') }}
            </button>
        </form>

        <p class="mt-6 text-center text-[12.5px] font-semibold text-gray-500">
            {{ t('auth.have_account') }}
            <Link :href="url.login" class="font-extrabold text-primary-600 hover:underline">{{ t('common.login') }}</Link>
        </p>
    </AuthLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import Icon from '../../Components/Icon.vue';
import { useStore } from '../../lib/store';

const { t, url } = useStore();
const showPassword = ref(false);

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post(url.register, {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>
