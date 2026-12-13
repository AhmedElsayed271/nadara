<?php

namespace App\Services;

use App\Models\Setting;

class StoreService
{
    protected ?array $cache = null;

    public function settings(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $setting = Setting::query()->first();

        return $this->cache = [
            'name' => $setting->site_name ?? config('app.name', 'Nadara'),
            'logo' => $setting && $setting->logo ? asset('uploads/settings/' . $setting->logo) : null,
            'currency' => $setting->currency ?? 'EGP',
            'currency_symbol' => $setting->currency_symbol ?? 'ج.م',
            'flat_shipping_fee' => (float) ($setting->flat_shipping_fee ?? 50),
            'free_shipping_threshold' => (float) ($setting->free_shipping_threshold ?? 500),
            'vat_rate' => (float) ($setting->vat_rate ?? 0),
            'contact_email' => $setting->contact_email ?? null,
            'contact_phone' => $setting->contact_phone ?? null,
            'address' => $setting->address ?? null,
        ];
    }

    public function currency(): string
    {
        return $this->settings()['currency'];
    }

    public function shippingFor(float $subtotal): float
    {
        $settings = $this->settings();

        if ($settings['free_shipping_threshold'] > 0 && $subtotal >= $settings['free_shipping_threshold']) {
            return 0.0;
        }

        return (float) $settings['flat_shipping_fee'];
    }

    public function taxFor(float $amount): float
    {
        $rate = $this->settings()['vat_rate'];

        return $rate > 0 ? round($amount * ($rate / 100), 2) : 0.0;
    }
}
