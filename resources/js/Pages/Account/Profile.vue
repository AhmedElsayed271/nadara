<template>
    <AccountLayout :title="t('account.profile')" :subtitle="t('account.welcome', { name: authUser?.name })">
        <div class="space-y-4">
            <!-- Profile info -->
            <div class="card p-5">
                <div class="mb-4 flex items-center gap-2.5">
                    <span class="grid h-8 w-8 place-items-center rounded-lg bg-primary-50 text-primary-600"><Icon name="user" :size="17" /></span>
                    <h2 class="text-[15px] font-extrabold text-ink">{{ t('account.title') }}</h2>
                </div>

                <form class="grid gap-3.5 sm:grid-cols-2" @submit.prevent="submitProfile">
                    <div>
                        <label class="label">{{ t('account.name') }}</label>
                        <input v-model="profileForm.name" type="text" class="input" autocomplete="name" />
                        <p v-if="profileForm.errors.name" class="mt-1 text-[11px] font-bold text-red-500">{{ profileForm.errors.name }}</p>
                    </div>
                    <div>
                        <label class="label">{{ t('account.email') }}</label>
                        <input v-model="profileForm.email" type="email" dir="ltr" class="input" autocomplete="email" />
                        <p v-if="profileForm.errors.email" class="mt-1 text-[11px] font-bold text-red-500">{{ profileForm.errors.email }}</p>
                    </div>
                    <div>
                        <label class="label">{{ t('account.phone') }}</label>
                        <input v-model="profileForm.phone" type="tel" dir="ltr" class="input" autocomplete="tel" />
                        <p v-if="profileForm.errors.phone" class="mt-1 text-[11px] font-bold text-red-500">{{ profileForm.errors.phone }}</p>
                    </div>
                    <div class="flex items-end sm:justify-end">
                        <button type="submit" class="btn-primary w-full !py-2.5 sm:w-auto" :disabled="profileForm.processing">
                            <Icon :name="profileForm.processing ? 'loader' : 'check'" :size="16" :class="profileForm.processing ? 'animate-spin' : ''" />
                            {{ t('account.save_changes') }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Password -->
            <div class="card p-5">
                <div class="mb-4 flex items-center gap-2.5">
                    <span class="grid h-8 w-8 place-items-center rounded-lg bg-primary-50 text-primary-600"><Icon name="lock" :size="17" /></span>
                    <h2 class="text-[15px] font-extrabold text-ink">{{ t('account.update_password') }}</h2>
                </div>

                <form class="grid gap-3.5 sm:grid-cols-3" @submit.prevent="submitPassword">
                    <div>
                        <label class="label">{{ t('account.current_password') }}</label>
                        <input v-model="passwordForm.current_password" type="password" class="input" autocomplete="current-password" />
                        <p v-if="passwordForm.errors.current_password" class="mt-1 text-[11px] font-bold text-red-500">{{ passwordForm.errors.current_password }}</p>
                    </div>
                    <div>
                        <label class="label">{{ t('account.new_password') }}</label>
                        <input v-model="passwordForm.password" type="password" class="input" autocomplete="new-password" />
                        <p v-if="passwordForm.errors.password" class="mt-1 text-[11px] font-bold text-red-500">{{ passwordForm.errors.password }}</p>
                    </div>
                    <div>
                        <label class="label">{{ t('auth.password_confirm') }}</label>
                        <input v-model="passwordForm.password_confirmation" type="password" class="input" autocomplete="new-password" />
                    </div>
                    <div class="sm:col-span-3">
                        <button type="submit" class="btn-primary !py-2.5" :disabled="passwordForm.processing">
                            <Icon :name="passwordForm.processing ? 'loader' : 'lock'" :size="16" :class="passwordForm.processing ? 'animate-spin' : ''" />
                            {{ t('account.update_password') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AccountLayout>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';
import AccountLayout from '../../Layouts/AccountLayout.vue';
import Icon from '../../Components/Icon.vue';
import { useStore } from '../../lib/store';

const props = defineProps({
    profile: { type: Object, required: true },
});

const { t, url, authUser } = useStore();

const profileForm = useForm({
    name: props.profile.name || '',
    email: props.profile.email || '',
    phone: props.profile.phone || '',
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function submitProfile() {
    profileForm.post(url.profile, { preserveScroll: true });
}

function submitPassword() {
    passwordForm.post(url.profilePassword, {
        preserveScroll: true,
        onFinish: () => passwordForm.reset('current_password', 'password', 'password_confirmation'),
    });
}
</script>
