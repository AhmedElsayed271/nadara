import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

export function useStore() {
    const page = usePage();

    const locale = computed(() => page.props.locale || 'ar');
    const direction = computed(() => page.props.direction || 'rtl');
    const store = computed(() => page.props.store || {});
    const authUser = computed(() => page.props.authUser || null);
    const cartSummary = computed(() => page.props.cartSummary || { count: 0 });
    const categories = computed(() => page.props.categories || []);

    const t = (key, replacements = {}) => {
        const segments = String(key).split('.');
        let value = page.props.translations;

        for (const segment of segments) {
            if (value == null || typeof value !== 'object') {
                value = undefined;
                break;
            }
            value = value[segment];
        }

        if (typeof value !== 'string') {
            return key;
        }

        return Object.entries(replacements).reduce(
            (result, [name, replacement]) => result.split(`:${name}`).join(String(replacement)),
            value
        );
    };

    const url = {
        home: `/${locale.value}`,
        catalog: `/${locale.value}/products`,
        search: `/${locale.value}/search`,
        deals: `/${locale.value}/products?on_sale=1`,
        cart: `/${locale.value}/cart`,
        checkout: `/${locale.value}/checkout`,
        login: `/${locale.value}/login`,
        register: `/${locale.value}/register`,
        logout: `/${locale.value}/logout`,
        account: `/${locale.value}/account`,
        orders: `/${locale.value}/account/orders`,
        addresses: `/${locale.value}/account/addresses`,
        addressStore: `/${locale.value}/account/addresses`,
        addressUpdate: (id) => `/${locale.value}/account/addresses/${id}`,
        addressDestroy: (id) => `/${locale.value}/account/addresses/${id}`,
        addressDefault: (id) => `/${locale.value}/account/addresses/${id}/default`,
        profile: `/${locale.value}/account/profile`,
        profilePassword: `/${locale.value}/account/profile/password`,
        forgotPassword: `/${locale.value}/password/forgot`,
        sendReset: `/${locale.value}/password/email`,
        resetPassword: `/${locale.value}/password/reset`,
        product: (slug) => `/${locale.value}/products/${slug}`,
        category: (slug) => `/${locale.value}/categories/${slug}`,
        vendor: (slug) => `/${locale.value}/vendors/${slug}`,
        cartStore: (id) => `/${locale.value}/cart/${id}`,
        cartUpdate: (id) => `/${locale.value}/cart/items/${id}`,
        cartDestroy: (id) => `/${locale.value}/cart/items/${id}`,
        order: (number) => `/${locale.value}/account/orders/${number}`,
        orderCancel: (number) => `/${locale.value}/account/orders/${number}/cancel`,
        payOrder: (number) => `/${locale.value}/checkout/pay/${number}`,
        checkoutSuccess: (number) => `/${locale.value}/checkout/success/${number}`,
        checkoutFailed: (number) => `/${locale.value}/checkout/failed/${number}`,
        switchLanguage: (code) => `/language/${code}`,
    };

    return { page, locale, direction, store, authUser, cartSummary, categories, t, url };
}

export function formatPrice(value, currency = 'EGP') {
    const amount = Number(value || 0);
    const formatted = new Intl.NumberFormat('en-US', {
        minimumFractionDigits: Number.isInteger(amount) ? 0 : 2,
        maximumFractionDigits: 2,
    }).format(amount);

    return `${formatted} ${currency}`;
}
