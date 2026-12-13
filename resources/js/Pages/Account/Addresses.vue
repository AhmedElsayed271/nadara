<template>
    <AccountLayout :title="t('account.addresses')" :subtitle="t('account.saved_addresses')">
        <div class="mb-4 flex items-center justify-between gap-3">
            <p class="text-[12.5px] font-semibold text-gray-500">{{ t('account.saved_addresses') }}</p>
            <button type="button" class="btn-primary btn-sm" @click="openCreate">
                <Icon name="plus" :size="15" />
                {{ t('account.add_address') }}
            </button>
        </div>

        <EmptyState v-if="!addresses.length" icon="map-pin" :title="t('account.no_addresses')">
            <button type="button" class="btn-primary" @click="openCreate">{{ t('account.add_address') }}</button>
        </EmptyState>

        <div v-else class="grid gap-3 sm:grid-cols-2">
            <div v-for="address in addresses" :key="address.id" class="card flex flex-col p-4">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="grid h-9 w-9 place-items-center rounded-lg bg-primary-50 text-primary-600">
                            <Icon name="map-pin" :size="17" />
                        </span>
                        <div>
                            <b class="block text-[12.5px] font-extrabold text-ink">{{ address.label || address.city }}</b>
                            <small class="text-[10.5px] font-semibold text-gray-400">{{ address.full_name }}</small>
                        </div>
                    </div>
                    <span v-if="address.is_default" class="badge-primary">{{ t('common.default') }}</span>
                </div>

                <p class="mt-3 text-[12px] leading-relaxed text-gray-500">{{ address.line }}</p>
                <p class="mt-1 text-[11px] font-semibold text-gray-500" dir="ltr">{{ address.phone }}</p>

                <div class="mt-3 flex flex-wrap items-center gap-1.5 border-t border-line pt-3">
                    <button type="button" class="btn-ghost btn-sm" @click="openEdit(address)">
                        <Icon name="edit" :size="13" />
                        {{ t('common.edit') }}
                    </button>
                    <button v-if="!address.is_default" type="button" class="btn-ghost btn-sm text-primary-600" @click="setDefault(address)">
                        <Icon name="check" :size="13" />
                        {{ t('account.default_address') }}
                    </button>
                    <button type="button" class="btn-ghost btn-sm ms-auto text-red-500 hover:!bg-red-50" @click="removeAddress(address)">
                        <Icon name="trash" :size="13" />
                        {{ t('common.delete') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal -->
        <div v-if="modalOpen" class="fixed inset-0 z-[90] flex items-end justify-center sm:items-center">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="modalOpen = false"></div>
            <div class="relative max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-t-3xl bg-white p-5 shadow-2xl sm:rounded-2xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-base font-extrabold text-ink">{{ editing ? t('common.edit') : t('account.add_address') }}</h3>
                    <button type="button" class="grid h-9 w-9 place-items-center rounded-lg text-gray-500 hover:bg-gray-100" @click="modalOpen = false">
                        <Icon name="x" :size="19" />
                    </button>
                </div>

                <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="submit">
                    <div class="sm:col-span-2">
                        <label class="label">{{ t('account.default_address') }} <span class="font-normal text-gray-400">({{ t('common.optional') }})</span></label>
                        <input v-model="form.label" type="text" class="input" placeholder="المنزل / العمل" />
                    </div>
                    <div>
                        <label class="label">{{ t('checkout.first_name') }}</label>
                        <input v-model="form.first_name" type="text" class="input" />
                        <p v-if="form.errors.first_name" class="mt-1 text-[11px] font-bold text-red-500">{{ form.errors.first_name }}</p>
                    </div>
                    <div>
                        <label class="label">{{ t('checkout.last_name') }}</label>
                        <input v-model="form.last_name" type="text" class="input" />
                    </div>
                    <div>
                        <label class="label">{{ t('checkout.phone') }}</label>
                        <input v-model="form.phone" type="tel" dir="ltr" class="input" />
                        <p v-if="form.errors.phone" class="mt-1 text-[11px] font-bold text-red-500">{{ form.errors.phone }}</p>
                    </div>
                    <div>
                        <label class="label">{{ t('checkout.email') }} <span class="font-normal text-gray-400">({{ t('common.optional') }})</span></label>
                        <input v-model="form.email" type="email" dir="ltr" class="input" />
                    </div>
                    <div>
                        <label class="label">{{ t('checkout.country') }}</label>
                        <input v-model="form.country" type="text" class="input" />
                    </div>
                    <div>
                        <label class="label">{{ t('checkout.city') }}</label>
                        <input v-model="form.city" type="text" class="input" />
                        <p v-if="form.errors.city" class="mt-1 text-[11px] font-bold text-red-500">{{ form.errors.city }}</p>
                    </div>
                    <div>
                        <label class="label">{{ t('checkout.area') }}</label>
                        <input v-model="form.area" type="text" class="input" />
                    </div>
                    <div>
                        <label class="label">{{ t('checkout.street') }}</label>
                        <input v-model="form.street" type="text" class="input" />
                        <p v-if="form.errors.street" class="mt-1 text-[11px] font-bold text-red-500">{{ form.errors.street }}</p>
                    </div>
                    <div>
                        <label class="label">{{ t('checkout.building') }}</label>
                        <input v-model="form.building" type="text" class="input" />
                    </div>
                    <div>
                        <label class="label">{{ t('checkout.apartment') }}</label>
                        <input v-model="form.apartment" type="text" class="input" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="flex cursor-pointer items-center gap-2.5 text-[12px] font-semibold text-gray-600">
                            <input v-model="form.is_default" type="checkbox" class="h-4 w-4 rounded border-line text-primary-600 focus:ring-primary-300" />
                            {{ t('account.default_address') }}
                        </label>
                    </div>

                    <div class="mt-2 flex gap-2 sm:col-span-2">
                        <button type="submit" class="btn-primary flex-1" :disabled="form.processing">
                            <Icon :name="form.processing ? 'loader' : 'check'" :size="16" :class="form.processing ? 'animate-spin' : ''" />
                            {{ t('common.save') }}
                        </button>
                        <button type="button" class="btn-secondary" @click="modalOpen = false">{{ t('common.cancel') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </AccountLayout>
</template>

<script setup>
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AccountLayout from '../../Layouts/AccountLayout.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Icon from '../../Components/Icon.vue';
import { useStore } from '../../lib/store';

defineProps({
    addresses: { type: Array, default: () => [] },
});

const { t, url } = useStore();

const modalOpen = ref(false);
const editing = ref(null);

const form = useForm({
    label: '',
    first_name: '',
    last_name: '',
    phone: '',
    email: '',
    country: 'Egypt',
    city: '',
    area: '',
    street: '',
    building: '',
    apartment: '',
    postal_code: '',
    notes: '',
    is_default: false,
});

function emptyAddress() {
    return {
        label: '',
        first_name: '',
        last_name: '',
        phone: '',
        email: '',
        country: 'Egypt',
        city: '',
        area: '',
        street: '',
        building: '',
        apartment: '',
        postal_code: '',
        notes: '',
        is_default: false,
    };
}

function resetForm() {
    form.defaults(emptyAddress());
    form.reset();
    form.clearErrors();
}

function openCreate() {
    editing.value = null;
    resetForm();
    modalOpen.value = true;
}

function openEdit(address) {
    editing.value = address;
    form.defaults({
        label: address.label || '',
        first_name: address.first_name || '',
        last_name: address.last_name || '',
        phone: address.phone || '',
        email: address.email || '',
        country: address.country || 'Egypt',
        city: address.city || '',
        area: address.area || '',
        street: address.street || '',
        building: address.building || '',
        apartment: address.apartment || '',
        postal_code: address.postal_code || '',
        notes: address.notes || '',
        is_default: Boolean(address.is_default),
    });
    form.reset();
    form.clearErrors();
    modalOpen.value = true;
}

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
            resetForm();
        },
    };

    if (editing.value) {
        form.post(url.addressUpdate(editing.value.id), options);
    } else {
        form.post(url.addressStore, options);
    }
}

function setDefault(address) {
    router.post(url.addressDefault(address.id), {}, { preserveScroll: true });
}

function removeAddress(address) {
    if (!window.confirm(t('common.confirm'))) return;

    router.delete(url.addressDestroy(address.id), { preserveScroll: true });
}
</script>
