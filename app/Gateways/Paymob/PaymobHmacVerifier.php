<?php

namespace App\Gateways\Paymob;

use Illuminate\Http\Request;

class PaymobHmacVerifier
{
    public function __construct(protected array $config)
    {
    }

    public function verifyRequest(Request $request): bool
    {
        $secret = (string) ($this->config['hmac_secret'] ?? '');

        if ($secret === '') {
            return false;
        }

        $payload = $request->input('obj', $request->all());
        $hmac = $request->input('hmac') ?? $request->query('hmac');

        if (!$hmac || !is_array($payload)) {
            return false;
        }

        return $this->verify($payload, (string) $hmac, $secret);
    }

    public function verify(array $payload, string $hmac, ?string $secret = null): bool
    {
        $secret = $secret ?? (string) ($this->config['hmac_secret'] ?? '');

        if ($secret === '' || $hmac === '') {
            return false;
        }

        $concatenated = '';

        foreach ($this->config['hmac_fields'] ?? [] as $field) {
            $value = data_get($payload, $field);

            if (is_bool($value)) {
                $value = $value ? 'true' : 'false';
            }

            $concatenated .= (string) $value;
        }

        $expected = hash_hmac('sha512', $concatenated, $secret);

        return hash_equals($expected, $hmac);
    }
}
