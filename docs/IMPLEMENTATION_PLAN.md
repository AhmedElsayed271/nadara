# خطة تنفيذ المتجر الإلكتروني — Laravel + Vue

> **الحالة:** تخطيط فقط — لا يوجد أي كود تنفيذي بعد.
>
> **تاريخ الخطة:** 2026-12-13
>
> **آخر تحديث:** تعديل الواجهة الأمامية من Next.js إلى **Laravel + Vue**.
>
> **المرجع البصري:** `docs/design/homepage-mockup.png` (سطح المكتب) و`docs/design/homepage-mobile-mockup.png` (الموبايل).

---

## 0. الملخص التنفيذي

المشروع الحالي هو **لوحة تحكم إدارية وبائعين** مبنية على Laravel 10، وليست متجرًا إلكترونيًا. المنتجات والأقسام والبائعون موجودون، لكن لا توجد واجهة متجر، ولا سلة، ولا طلبات، ولا دفع.

الخطة تقوم على:

1. بناء واجهة متجر كاملة باستخدام **Laravel + Vue 3 + Inertia.js + Tailwind CSS**.
2. الإبقاء على لوحة التحكم الحالية (Blade) وتوسيعها بصفحات الطلبات والمدفوعات.
3. بناء طبقة خدمات (Services) مشتركة بين واجهة المتجر وأي API مستقبلي.
4. إضافة كتالوج عام، سلة، Checkout، طلبات، ومخزون.
5. بناء طبقة دفع متعددة البوابات مع **Paymob** كأول بوابة.

**لماذا Laravel + Vue + Inertia؟**

- نشر واحد (Single Deployment) — لا حاجة لسيرفر Node منفصل أو BFF.
- استخدام جلسات Laravel (`web` guard) بدل تعريض JWT في المتصفح.
- CSRF والحماية مدمجة، ولا حاجة لفتح CORS للمتجر.
- إعادة استخدام كامل للـ Validation، الـ Services، والـ Models الحالية.
- Vue 3 يوفر تفاعلية قوية للسلة والفلاتر والـ Checkout.
- Inertia يجعل التنقل SPA-like بدون إدارة Router/API منفصل.

**البديل:** Vue 3 SPA منفصل + Laravel API + Sanctum/JWT.
- مناسب فقط إذا كان هناك تطبيق موبايل أو فريق Frontend منفصل.
- أكثر تعقيدًا: CORS، Auth، Build/Deploy منفصل.
- **غير مُوصى به الآن.**

---

## 1. تحليل الوضع الحالي

### 1.1 التقنيات

| العنصر | الحالة |
|---|---|
| Laravel | 10.48.12 |
| PHP | `^8.1` |
| قاعدة البيانات | MySQL — `lyvoDashboardVendors` |
| الواجهة الحالية | Blade + Custom Admin CSS + jQuery/DataTables/Select2/Toastr |
| Build Tool | Laravel Mix 6 (لا يوجد `package-lock` أو `node_modules`) |
| Auth | `web` / `user` (Session) + `user_api` (JWT) |
| الصلاحيات | Laratrust + `config/global.php` |
| الترجمة | `ar` / `en` عبر `resources/lang` |

> ملاحظة: لوحة التحكم لا تستخدم `mix()` أو `@vite` في الـ Views؛ تعتمد على `public/assets` وCDN. لذلك إضافة Vite للمتجر آمنة ولن تكسر لوحة التحكم.

### 1.2 الموجود فعليًا

- إدارة المستخدمين والأدوار والصلاحيات.
- إدارة الأقسام (هرمية + ترجمة AR/EN).
- إدارة البائعين (مرتبطين بـ `users` + شعار + حالة + صلاحيات منتجات).
- إدارة المنتجات:
  - SKU فريد لكل بائع.
  - صور متعددة + صورة رئيسية + ترتيب.
  - ترجمة عربية في `product_translations`.
  - استيراد CSV حتى 5000 صف.
  - رفع صور بالـ SKU.
  - إشعارات للأدمن + Activity Log.
- الإعدادات والبروفايل.
- API مستخدمين فقط (Login/Register/Profile/Password/Image).

### 1.3 غير الموجود

- واجهة متجر عامة.
- ربط المنتجات بالأقسام.
- Slug/Status/Published للمنتجات.
- سلة وعناوين عملاء.
- طلبات وOrder Items وStatus History.
- دفع وWebhooks وRefunds.
- شحن/ضرائب/كوبونات.
- تسجيل عميل مناسب (Email/Phone).
- استعادة كلمة المرور.
- صفحات إدارة الطلبات والمدفوعات.

### 1.4 المشاكل الحالية المهمة

| # | المشكلة | الأثر |
|---|---|---|
| 1 | `JWT_TTL = null` | توكنات API لا تنتهي — خطر أمني |
| 2 | لا Refresh/Revocation | جلسات مسروقة تظل صالحة |
| 3 | `CORS = *` | يجب تقييده حتى لو المتجر لا يستخدم API |
| 4 | لا Rate Limiting للـ Auth | Brute force |
| 5 | ردود API غير موحّدة | صعوبة التكامل |
| 6 | `resources/lang/api.php` غير موجود | رسائل مفاتيح بدل نصوص |
| 7 | `settings` غير موجود في `config/global.php` | فحص الصلاحية لا يعمل لغير Super |
| 8 | Category/Setting بدون `permissionMiddleware` | حماية ناقصة |
| 9 | Hard Delete للمنتجات/البائعين | يكسر تاريخ الطلبات |
| 10 | `products.image` يكرر الصورة الرئيسية | مصدران للحقيقة |
| 11 | لا `status/slug/category` للمنتج | لا يمكن بناء كتالوج عام |
| 12 | `Queue = sync`, `Session = file` | غير مناسب للإنتاج والتوسع |
| 13 | صور موزعة بين `storage` و`public/uploads` | عدم اتساق |

---

## 2. المعمارية المقترحة

### 2.1 نظرة عامة

```text
Browser
  │
  ├── Storefront (Laravel + Inertia + Vue 3)
  │       ├── Session Auth (web guard)
  │       ├── Inertia Pages/Components
  │       └── Laravel Controllers → Services → Models/DB
  │
  ├── Admin Dashboard (Blade الحالي + صفحات جديدة)
  │       └── Session Auth (user guard) + Permissions
  │
  └── Payment Webhooks (API Routes)
          └── HMAC Verification → PaymentService
```

### 2.2 الطبقات

| الطبقة | المسؤولية |
|---|---|
| `Storefront Controllers` | استقبال الطلبات، Validation، إرجاع Inertia Responses |
| `Services` | منطق الأعمال: Catalog, Cart, Checkout, Orders, Payments |
| `Models` | Eloquent Relations + Scopes |
| `Inertia Middleware` | مشاركة Locale/Auth/Cart/Flash/Settings |
| `Vue Pages` | واجهات المتجر |
| `Vue Components` | مكونات قابلة لإعادة الاستخدام |
| `Pinia Stores` | حالة السلة/الواجهة |
| `Admin Controllers` | إدارة الطلبات والمدفوعات |

### 2.3 الحزم المطلوبة (للمرحلة التنفيذية)

**Backend:**
- `inertiajs/inertia-laravel`

**Frontend:**
- `vue@3`
- `@inertiajs/vue3`
- `@vitejs/plugin-vue`
- `laravel-vite-plugin`
- `vite`
- `tailwindcss`
- `pinia`
- `@tailwindcss/forms` (اختياري)
- `axios` (موجود أصلًا)

**ملاحظة:** لن يتم تثبيت أي حزمة الآن؛ هذا جزء من خطة التنفيذ بعد الموافقة.

---

## 3. هيكل الواجهة الأمامية (Laravel + Vue)

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Storefront/
│   │   │   ├── HomeController.php
│   │   │   ├── ProductController.php
│   │   │   ├── CategoryController.php
│   │   │   ├── VendorController.php
│   │   │   ├── SearchController.php
│   │   │   ├── CartController.php
│   │   │   ├── CheckoutController.php
│   │   │   ├── PaymentController.php
│   │   │   ├── AuthController.php
│   │   │   └── Account/
│   │   │       ├── DashboardController.php
│   │   │       ├── OrderController.php
│   │   │       ├── AddressController.php
│   │   │       └── ProfileController.php
│   │   ├── Dashboard/              # الموجود حاليًا + جديد
│   │   │   ├── OrderController.php
│   │   │   ├── PaymentController.php
│   │   │   └── RefundController.php
│   │   └── Api/
│   │       └── Payments/
│   │           └── PaymobWebhookController.php
│   ├── Middleware/
│   │   └── HandleInertiaRequests.php
│   ├── Requests/
│   │   ├── Storefront/
│   │   │   ├── Cart/
│   │   │   ├── Checkout/
│   │   │   ├── Account/
│   │   │   └── Auth/
│   │   └── Payments/
│   └── Resources/                  # للـ API المستقبلي
├── Models/
│   ├── Cart.php
│   ├── CartItem.php
│   ├── Address.php
│   ├── Order.php
│   ├── OrderItem.php
│   ├── OrderAddress.php
│   ├── OrderStatusHistory.php
│   ├── StockReservation.php
│   ├── Payment.php
│   ├── PaymentTransaction.php
│   ├── PaymentWebhookEvent.php
│   └── Refund.php
├── Services/
│   ├── CatalogService.php
│   ├── CartService.php
│   ├── CheckoutService.php
│   ├── OrderService.php
│   └── Payments/
│       ├── PaymentGatewayManager.php
│       ├── PaymentService.php
│       └── PaymentStateMachine.php
└── Gateways/Paymob/
    ├── PaymobGateway.php
    ├── PaymobClient.php
    └── PaymobHmacVerifier.php

resources/
├── js/
│   ├── app.js                      # Bootstrap Vue + Inertia
│   ├── Pages/
│   │   └── Storefront/
│   │       ├── Home.vue
│   │       ├── Products/
│   │       │   ├── Index.vue
│   │       │   └── Show.vue
│   │       ├── Categories/Show.vue
│   │       ├── Vendors/Show.vue
│   │       ├── Cart/Index.vue
│   │       ├── Checkout/
│   │       │   ├── Index.vue
│   │       │   ├── Payment.vue
│   │       │   └── Callback.vue
│   │       ├── Auth/
│   │       │   ├── Login.vue
│   │       │   ├── Register.vue
│   │       │   ├── ForgotPassword.vue
│   │       │   └── ResetPassword.vue
│   │       └── Account/
│   │           ├── Dashboard.vue
│   │           ├── Orders/Index.vue
│   │           ├── Orders/Show.vue
│   │           ├── Addresses/Index.vue
│   │           └── Profile.vue
│   ├── Layouts/
│   │   ├── StorefrontLayout.vue
│   │   ├── AccountLayout.vue
│   │   └── AuthLayout.vue
│   ├── Components/
│   │   ├── Layout/
│   │   │   ├── AppHeader.vue
│   │   │   ├── AppFooter.vue
│   │   │   └── MobileNav.vue
│   │   ├── UI/
│   │   │   ├── BaseButton.vue
│   │   │   ├── BaseInput.vue
│   │   │   ├── BaseModal.vue
│   │   │   ├── BaseBadge.vue
│   │   │   ├── EmptyState.vue
│   │   │   ├── SkeletonCard.vue
│   │   │   └── Pagination.vue
│   │   ├── Product/
│   │   │   ├── ProductCard.vue
│   │   │   ├── ProductGrid.vue
│   │   │   ├── ProductGallery.vue
│   │   │   ├── PriceTag.vue
│   │   │   ├── RatingStars.vue
│   │   │   └── FilterSidebar.vue
│   │   ├── Cart/
│   │   │   ├── CartDrawer.vue
│   │   │   ├── CartItemRow.vue
│   │   │   └── CartSummary.vue
│   │   └── Checkout/
│   │       ├── CheckoutStepper.vue
│   │       ├── AddressForm.vue
│   │       └── OrderSummary.vue
│   ├── Stores/
│   │   ├── cart.js
│   │   └── ui.js
│   ├── Composables/
│   │   ├── useCart.js
│   │   ├── useLocale.js
│   │   └── useCurrency.js
│   └── i18n/
│       ├── ar.js
│       └── en.js
└── views/
    ├── app.blade.php               # Root Inertia
    └── Dashboard/                  # يبقى كما هو
```

### 3.1 Root Template

`resources/views/app.blade.php`:

```blade
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @vite(['resources/js/app.js', 'resources/css/app.css'])
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
```

### 3.2 HandleInertiaRequests

مشاركة:

- `locale`, `dir`.
- `auth.user` (بيانات مختصرة).
- `cart.count` و`cart.items` للعميل/الضيف.
- `flash.success/error`.
- `store` (اسم المتجر، العملة، الشعار، بيانات التواصل).
- `categories` (للـ Header/Footer) مع Cache.

---

## 4. المصادقة (Authentication)

### 4.1 الحرّاس

| السياق | Guard | Driver |
|---|---|---|
| المتجر | `web` | Session |
| لوحة التحكم | `user` | Session |
| API مستقبلي | `user_api` | JWT |

كلها تستخدم نفس `users` provider.

### 4.2 تسجيل العميل

- إضافة `phone` إلى `users`.
- التسجيل يقبل: `name`, `email`, `phone`, `password`, `password_confirmation`.
- `username` يُولّد تلقائيًا من البريد أو رقم الهاتف للحفاظ على توافق الجداول الحالية.
- تسجيل الدخول يقبل `email` أو `phone` أو `username`.
- التحقق من البريد اختياري في المرحلة الأولى.

### 4.3 الحماية

- Login/Register: `guest:web`.
- Checkout/Account: `auth:web`.
- Logout: `POST` + CSRF + `Auth::guard('web')->logout()`.
- Rate Limiting: 5 محاولات/دقيقة للـ Login، 3 للـ Register.
- لا يتم تعريض JWT للمتصفح في المتجر.

### 4.4 استعادة كلمة المرور

- `password_resets` موجود.
- إضافة مسارات/شاشات Forgot/Reset.
- إرسال بريد عبر Laravel Mail.
- **قرار مطلوب:** مزود البريد.

---

## 5. السلة (Cart)

### 5.1 الأنواع

- **Guest Cart**: مرتبطة بـ `session_id` أو `guest_token` موقّع.
- **User Cart**: مرتبطة بـ `user_id`.
- عند تسجيل الدخول: دمج Guest Cart في User Cart.

### 5.2 التخزين

- Server-side في `carts` و`cart_items` (المصدر النهائي).
- Pinia `useCartStore` يدير:
  - `count` للـ Header.
  - `drawerOpen`.
  - تحديثات متفائلة (Optimistic) مع Inertia.
- العمليات:
  - إضافة/تعديل/حذف.
  - التحقق من المخزون.
  - حساب الإجماليات Server-side.

### 5.3 القواعد

- لا نثق بسعر العميل — السعر من DB.
- منع إضافة كمية أكبر من المخزون.
- منتج غير منشور أو بائع موقوف لا يُضاف.
- عند حذف منتج: يُزال من السلة أو يُعلّم كغير متاح.

---

## 6. الطلبات والـ Checkout

### 6.1 Checkout Flow

1. Cart → Checkout.
2. بيانات الاتصال (Guest أو Logged-in).
3. عنوان الشحن.
4. طريقة الشحن.
5. مراجعة الطلب.
6. إنشاء Order بحالة `pending_payment`.
7. حجز المخزون (`stock_reservations`) لمدة 15 دقيقة.
8. تحويل إلى Paymob.
9. Webhook يؤكد الدفع.
10. الطلب → `paid/processing`، المخزون يُخصم نهائيًا، السلة تُفرّغ.
11. عند الفشل/انتهاء المهلة → إلغاء الطلب وتحرير المخزون.

### 6.2 حالات الطلب

```text
pending_payment
      │
      ├── paid → processing → shipped → delivered
      │
      ├── failed
      └── cancelled (expired / user / admin)
```

### 6.3 حالات الدفع

```text
pending → processing → requires_action → paid
        └────────────→ failed
paid → partially_refunded → refunded
```

### 6.4 المخزون

- حجز عند إنشاء الطلب.
- خصم نهائي عند الدفع.
- تحرير تلقائي عبر Job عند انتهاء المهلة.
- استخدام `lockForUpdate` لمنع Oversell.

---

## 7. معمارية الدفع

### 7.1 المكوّنات

```text
PaymentGatewayInterface
        ▲
        │
  PaymobGateway
        │
PaymentGatewayManager
        │
  PaymentService
        │
PaymentStateMachine
```

### 7.2 الواجهة

```php
interface PaymentGatewayInterface
{
    public function name(): string;

    public function initiate(Order $order, Payment $payment): PaymentInitiation;

    public function verifyWebhook(Request $request): WebhookResult;

    public function fetch(Payment $payment): PaymentResult;

    public function refund(Payment $payment, int $amountCents, ?string $reason = null): RefundResult;

    public function supportsRefunds(): bool;
}
```

### 7.3 Paymob Flow

1. `POST /api/auth/tokens` → `auth_token`.
2. `POST /api/ecommerce/orders` → `provider_order_id`.
3. `POST /api/acceptance/payment_keys` → `payment_token`.
4. Redirect to iframe:
   `https://accept.paymob.com/api/acceptance/iframes/{iframe_id}?payment_token={payment_token}`
5. Webhook/Redirect بعد الدفع.
6. `GET /api/acceptance/transactions/{transaction_id}` للتحقق.
7. Refund:
   `POST /api/acceptance/refunds`.

### 7.4 الأمان

- HMAC SHA512 + `hash_equals`.
- التحقق من المبلغ والعملة.
- Idempotency:
  - `payments.reference` UUID.
  - `payment_webhook_events` unique `(provider, event_key)`.
  - `merchant_order_id = order.number . '-' . payment.reference`.
- لا نعتبر الطلب مدفوعًا من Redirect.
- Webhook فقط هو المصدر الموثوق.
- Reconciliation Job كل 5 دقائق للمدفوعات المعلقة.

### 7.5 الملفات

```text
app/Contracts/Payments/PaymentGatewayInterface.php
app/DTO/Payments/*.php
app/Services/Payments/PaymentGatewayManager.php
app/Services/Payments/PaymentService.php
app/Services/Payments/PaymentStateMachine.php
app/Gateways/Paymob/PaymobGateway.php
app/Gateways/Paymob/PaymobClient.php
app/Gateways/Paymob/PaymobHmacVerifier.php
app/Http/Controllers/Storefront/PaymentController.php
app/Http/Controllers/Api/Payments/PaymobWebhookController.php
app/Models/Payment.php
app/Models/PaymentTransaction.php
app/Models/PaymentWebhookEvent.php
app/Models/Refund.php
app/Jobs/ReconcilePendingPayments.php
config/payments.php
```

---

## 8. قاعدة البيانات

### 8.1 موجود وسيُعاد استخدامه

`users`, `vendors`, `products`, `product_images`, `product_translations`, `categories`, `categories_translations`, `settings`, `activity_log`, `notifications`, `media`, Laratrust tables.

### 8.2 تعديلات

**`products`:**
- `slug` (unique)
- `status` (`draft/published/archived`)
- `compare_at_price`
- `is_featured`
- `published_at`
- `low_stock_threshold`
- `weight` (اختياري)

**`users`:**
- `phone` (unique nullable)
- `default_address_id` (اختياري)

**`settings`:**
- `currency`
- `currency_symbol`
- `flat_shipping_fee`
- `free_shipping_threshold`
- `contact_email`
- `contact_phone`
- `address`

**`categories`:**
- `slug`
- `image`
- `sort_order`

### 8.3 جداول جديدة

| الجدول | الغرض |
|---|---|
| `category_product` | ربط المنتج بأكثر من قسم |
| `addresses` | عناوين العملاء |
| `carts` | سلة مسجّل/ضيف |
| `cart_items` | عناصر السلة |
| `orders` | الطلبات |
| `order_items` | عناصر الطلب + Snapshot |
| `order_addresses` | عنوان الشحن/الفاتورة |
| `order_status_histories` | تاريخ الحالات |
| `stock_reservations` | حجز المخزون |
| `payments` | محاولات الدفع |
| `payment_transactions` | سجل استدعاءات البوابة |
| `payment_webhook_events` | منع تكرار Webhooks |
| `refunds` | المرتجعات |
| `coupons` + `coupon_redemptions` | كوبونات (اختياري) |
| `shipping_methods` | طرق الشحن (اختياري) |
| `reviews` | تقييمات (اختياري) |
| `wishlists` | قائمة أمنيات (اختياري) |

### 8.4 العلاقات

```text
User      hasMany Orders, Addresses, Carts
Vendor    hasMany Products, OrderItems
Product   belongsToMany Categories
          hasMany Images, Translations, OrderItems
Cart      belongsTo User (nullable)
          hasMany CartItems
Order     belongsTo User (nullable)
          hasMany OrderItems, Payments, StatusHistories
          hasOne  ShippingAddress, BillingAddress
Payment   belongsTo Order
          hasMany Transactions, Refunds
```

### 8.5 قيود الأمان

- `order_items.product_id` → `nullOnDelete`.
- `order_items.vendor_id` → `nullOnDelete`.
- `payments.order_id` → `restrictOnDelete`.
- Snapshot للعنوان/SKU/السعر داخل الطلب.
- Soft Deletes للمنتجات والبائعين.
- لا حذف نهائي للطلبات.
- `$fillable` في الموديلات الجديدة.
- عدم تخزين بيانات البطاقة.

---

## 9. واجهة المستخدم (UI/UX)

### 9.1 الهوية

| العنصر | القيمة |
|---|---|
| Primary | `#4F46E5` |
| Primary Dark | `#4338CA` |
| Ink | `#111827` |
| Muted | `#6B7280` |
| Background | `#F7F8FC` |
| Surface | `#FFFFFF` |
| Border | `#E6E9F0` |
| Accent | `#F59E0B` |
| Success | `#10B981` |
| Danger | `#EF4444` |
| خط عربي | Cairo |
| خط إنجليزي | Inter |
| Radius | 12 / 16 px |

### 9.2 الصفحات

- **Home**: Hero + Trust + Categories + Best Sellers + Deals + New Arrivals + Vendors + Newsletter.
- **Products Index**: Breadcrumbs + Filters + Sort + Grid + Pagination.
- **Product Show**: Gallery + Buy Box + Tabs + Related.
- **Cart**: Drawer + Page + Coupon + Summary.
- **Checkout**: Stepper + Address + Shipping + Payment + Review.
- **Auth**: Login/Register/Forgot/Reset.
- **Account**: Overview + Orders + Order Details + Addresses + Profile.
- **Admin**: Orders/Payments/Refunds (Blade).

### 9.3 RTL / LTR

- `dir` على `<html>`.
- Tailwind logical utilities: `ms-*`, `me-*`, `ps-*`, `pe-*`, `text-start`, `text-end`.
- Cairo للعربية، Inter للإنجليزية.
- تنسيق العملة والتاريخ عبر `Intl`.

### 9.4 Responsive

- 360 / 640 / 768 / 1024 / 1280.
- Mobile Bottom Nav: Home, Categories, Cart, Account.
- Grid: 2 موبايل / 3 تابلت / 4 ديسكتوب.
- Sticky Add to Cart على الموبايل.

### 9.5 SEO

- Inertia `<Head>` لكل صفحة: Title/Description/Canonical/OG.
- روابط `/{locale}/products/{slug}`.
- Sitemap وRobots.
- **Inertia SSR** مُوصى به قبل الإنتاج لتحسين الفهرسة.
- بيانات منظمة `Product`/`BreadcrumbList` (JSON-LD).

---

## 10. المسارات المقترحة

> جميعها مقترحة وغير موجودة حاليًا.

### 10.1 Storefront (Session + Locale Prefix)

```text
GET  /{locale}                              Home
GET  /{locale}/products                     Listing
GET  /{locale}/products/{slug}              Details
GET  /{locale}/categories/{slug}            Category
GET  /{locale}/vendors/{slug}               Vendor
GET  /{locale}/search                       Search
GET  /{locale}/cart                         Cart
POST /{locale}/cart/items                   Add
PATCH/{locale}/cart/items/{id}              Update
DELETE/{locale}/cart/items/{id}             Remove
POST /{locale}/cart/merge                   Merge Guest Cart
GET  /{locale}/checkout                     Checkout
POST /{locale}/checkout                     Place Order
GET  /{locale}/checkout/payment/{order}     Payment Page
POST /{locale}/checkout/payment/{order}     Initiate Paymob
GET  /{locale}/checkout/callback            Callback
GET  /{locale}/login                        Login
POST /{locale}/login                        Login
GET  /{locale}/register                     Register
POST /{locale}/register                     Register
POST /{locale}/logout                       Logout
GET  /{locale}/account                      Dashboard
GET  /{locale}/account/orders               Orders
GET  /{locale}/account/orders/{number}      Order Details
GET  /{locale}/account/addresses            Addresses
POST /{locale}/account/addresses            Create
PATCH/{locale}/account/addresses/{id}       Update
DELETE/{locale}/account/addresses/{id}      Delete
```

### 10.2 Payment Webhooks

```text
POST /api/payments/webhooks/paymob
GET  /api/payments/webhooks/paymob          (إن دعم Paymob)
```

### 10.3 Admin (Blade)

```text
GET  /{locale}/dashboard/orders
GET  /{locale}/dashboard/orders/{id}
POST /{locale}/dashboard/orders/{id}/status
GET  /{locale}/dashboard/payments
GET  /{locale}/dashboard/payments/{id}
GET  /{locale}/dashboard/refunds
POST /{locale}/dashboard/refunds
```

---

## 11. خارطة الطريق

### Phase 0 — القرارات

- تثبيت Stack: Laravel + Vue + Inertia.
- اللغة الافتراضية.
- Guest Checkout.
- الشحن/الضرائب/العملة.
- Paymob Sandbox.
- بيانات البريد.

**الناتج:** قرارات مكتوبة + عقد الصفحات/الحقول.
**الاختبار:** `php artisan test` الحالي يظل أخضر.

### Phase 1 — Tooling & Layout

- إضافة Vite + Vue + Inertia + Tailwind + Pinia.
- `app.blade.php` + `HandleInertiaRequests`.
- Layouts: Header/Footer/MobileNav.
- Design Tokens + Components الأساسية.

**الملفات:** `package.json`, `vite.config.js`, `resources/js/app.js`, `resources/views/app.blade.php`, `resources/js/Layouts/*`, `resources/js/Components/UI/*`.
**الاختبار:** Build + `npm run dev` + فتح الصفحة الرئيسية.

### Phase 2 — Catalog Backend + Pages

- إضافة `slug/status/category`.
- `CatalogService`.
- Home/Listing/Details/Category/Vendor.
- Filters/Sort/Pagination.
- SEO Head.

**الملفات:** Migrations + Models + Storefront Controllers + Vue Pages.
**الاختبار:** Feature Tests + Playwright للفلاتر.

### Phase 3 — Auth & Account Skeleton

- Customer Register/Login/Logout.
- Forgot/Reset.
- Account Layout + Profile.
- `phone` في `users`.

**الاختبار:** Auth Feature Tests + Validation + Rate Limit.

### Phase 4 — Cart & Addresses

- CartService + Guest/User Cart + Merge.
- Cart Drawer/Page.
- Addresses CRUD.

**الاختبار:** Merge، صلاحيات، حساب الإجماليات.

### Phase 5 — Checkout & Orders

- CheckoutService + OrderService.
- Stock Reservation.
- Orders + Status History.
- Admin Orders Screens.

**الاختبار:** منع Oversell، إلغاء الطلب، تحرير المخزون.

### Phase 6 — Payments

- PaymentGatewayInterface + Manager + Service.
- Paymob + HMAC + Webhook + Reconciliation.
- Refunds.
- Admin Payments Screens.

**الاختبار:** `Http::fake`، HMAC، Webhook مكرر، Amount mismatch، Refund.

### Phase 7 — Account Orders & Emails

- Order History/Details/Tracking.
- Emails: تأكيد الطلب، الدفع، الشحن.
- Notifications.

### Phase 8 — SEO & Performance

- Inertia SSR.
- Sitemap/Robots/JSON-LD.
- Image Optimization.
- Cache + Indexes.

### Phase 9 — Hardening

- Security Review.
- Rate Limiting.
- Logs/Monitoring.
- Backup/Restore.
- Documentation.

---

## 12. المخاطر والتوصيات

### 12.1 مخاطر تقنية

| الخطر | التخفيف |
|---|---|
| Inertia SSR يضيف Node Runtime | تفعيله قبل الإنتاج فقط، أو البدء بـ CSR |
| تعارض Vite مع Mix | لا يوجد `mix()` في الـ Views؛ إزالة Mix بعد التحقق |
| تعارض Guards | `web` للمتجر، `user` للأدمن، `user_api` للـ API |
| JWT ضعيف | ضبط TTL + Refresh + Revocation |
| Hard Delete | Soft Delete + Snapshots |
| Oversell | Stock Reservation + `lockForUpdate` |
| Webhook مزيّف/مكرر | HMAC + Idempotency |
| Paymob Redirect وحده | لا يُعتد به؛ Webhook فقط |
| SEO | SSR + Meta + Sitemap |
| صور ثقيلة | Thumbnails/WebP/Lazy Loading |

### 12.2 قرارات مطلوبة

1. **Guest Checkout**: مسموح أم تسجيل الدخول إلزامي؟
2. **اللغة الافتراضية**: `ar` أم `en`؟
3. **الشحن**: سعر ثابت / محافظات / استلام من الفرع؟
4. **الضرائب**: VAT؟ وما النسبة؟
5. **العملة**: EGP فقط أم متعددة؟
6. **Paymob**: Card فقط أم Card + Wallet؟ وهل بيانات Sandbox جاهزة؟
7. **الأقسام**: منتج واحد لقسم أم متعدد الأقسام؟
8. **نطاق إضافي**: تقييمات/كوبونات/قائمة أمنيات/فواتير PDF؟
9. **SSR**: نفعّل Inertia SSR قبل الإنتاج أم نبدأ CSR؟
10. **البريد**: ما مزود SMTP؟
11. **البيانات الحالية**: ترحيل المنتجات إلى Slug/Status/أقسام؟
12. **لوحة الإدارة**: تبقى Blade (مُوصى به)؟

---

## 13. معايير القبول

- [ ] المستخدم يتصفح المنتجات والأقسام بالعربية والإنجليزية.
- [ ] البحث والفلاتر تعمل مع Pagination.
- [ ] إضافة/تعديل/حذف من السلة.
- [ ] Guest Cart يُدمج بعد تسجيل الدخول.
- [ ] Checkout ينشئ طلبًا ويحجز المخزون.
- [ ] Paymob Sandbox يعمل End-to-End.
- [ ] Webhook مكرر لا يغيّر الحالة مرتين.
- [ ] Refund يعمل ويُحدّث الحالة.
- [ ] العميل يرى طلباته وتفاصيلها.
- [ ] الأدمن يدير الطلبات والمدفوعات.
- [ ] RTL/LTR سليمان.
- [ ] لا بيانات بطاقة مخزنة.
- [ ] الاختبارات الخلفية والأمامية خضراء.

---

## 14. المراجع الداخلية

- `README.md` — نظرة عامة.
- `guides.md` — دليل المشروع الحالي.
- `AI_GUIDE.md` — نمط إنشاء CRUD.
- `routes/admin.php` — لوحة التحكم.
- `routes/api.php` — API الحالي.
- `config/auth.php` — الحرّاس.
- `config/global.php` — الصلاحيات.
- `app/Services/ProductImportService.php` — نمط الاستيراد.
- `public/assets/admin/css/theme.css` — الهوية البصرية الحالية.
- `docs/design/homepage-mockup.png` — نموذج الصفحة الرئيسية (سطح المكتب).
- `docs/design/homepage-mobile-mockup.png` — نموذج الصفحة الرئيسية (الموبايل).
- `docs/design/homepage-mockup.html` — المصدر القابل للتعديل لنموذج سطح المكتب.
- `docs/design/homepage-mobile-mockup.html` — المصدر القابل للتعديل لنموذج الموبايل.

---

## 15. الموافقة

**هل توافق على هذه الخطة، أم تريد إجراء تغييرات قبل أن نبدأ؟**

**Do you approve this implementation plan, or would you like to make changes before we start?**
