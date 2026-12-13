<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default payment gateway
    |--------------------------------------------------------------------------
    */

    'default' => env('PAYMENT_DEFAULT_GATEWAY', 'paymob'),

    'currency' => env('PAYMENT_CURRENCY', 'EGP'),

    /*
    |--------------------------------------------------------------------------
    | Registered gateways
    |--------------------------------------------------------------------------
    | Each gateway can be enabled/disabled from the environment. A gateway is
    | only available when enabled AND properly configured (see the gateway).
    */

    'gateways' => [
        'paymob' => [
            'enabled' => env('PAYMOB_ENABLED', false),
        ],
        'cod' => [
            'enabled' => env('PAYMENT_COD_ENABLED', true),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Paymob (Accept) configuration
    |--------------------------------------------------------------------------
    */

    'paymob' => [
        'base_url' => env('PAYMOB_BASE_URL', 'https://accept.paymob.com'),
        'api_key' => env('PAYMOB_API_KEY'),
        'integration_id' => env('PAYMOB_INTEGRATION_ID'),
        'iframe_id' => env('PAYMOB_IFRAME_ID'),
        'hmac_secret' => env('PAYMOB_HMAC_SECRET'),
        'currency' => env('PAYMOB_CURRENCY', 'EGP'),
        'refunds_enabled' => env('PAYMOB_REFUNDS_ENABLED', true),
        'timeout' => env('PAYMOB_TIMEOUT', 20),

        /*
        | Field order is defined by Paymob and must not be changed unless the
        | provider changes its documentation.
        */
        'hmac_fields' => [
            'amount_cents',
            'created_at',
            'currency',
            'error_occured',
            'has_parent_transaction',
            'id',
            'integration_id',
            'is_3d_secure',
            'is_auth',
            'is_capture',
            'is_refunded',
            'is_standalone_payment',
            'is_voided',
            'order.id',
            'owner',
            'source_data.pan',
            'source_data.sub_type',
            'source_data.type',
            'success',
        ],
    ],

];
