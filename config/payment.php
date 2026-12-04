<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Payment Gateway Driver
    |--------------------------------------------------------------------------
    |
    | Driver yang aktif untuk pemrosesan pembayaran realtime donasi.
    | Pilihan yang didukung: 'simulator', 'midtrans', 'xendit', 'tripay'
    |
    */
    'default' => env('PAYMENT_GATEWAY_DRIVER', 'simulator'),

    /*
    |--------------------------------------------------------------------------
    | Sandbox / Simulator Settings
    |--------------------------------------------------------------------------
    |
    | Mengaktifkan mode simulator untuk pengujian instan tanpa kredensial pihak ketiga.
    |
    */
    'simulator' => [
        'enabled' => env('PAYMENT_GATEWAY_SIMULATOR_ENABLED', true),
        'secret_key' => env('PAYMENT_GATEWAY_SIMULATOR_SECRET', 'sc_sim_secret_key_2026'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Midtrans Configuration
    |--------------------------------------------------------------------------
    |
    | Kredensial untuk integrasi Midtrans Snap & Core API.
    |
    */
    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY', ''),
        'client_key' => env('MIDTRANS_CLIENT_KEY', ''),
        'signature_key' => env('MIDTRANS_SIGNATURE_KEY', ''),
        'merchant_id' => env('MIDTRANS_MERCHANT_ID', ''),
        'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
        'is_sanitized' => true,
        'is_3ds' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Xendit Configuration
    |--------------------------------------------------------------------------
    |
    | Kredensial untuk integrasi Xendit Payment Gateway.
    |
    */
    'xendit' => [
        'secret_key' => env('XENDIT_SECRET_KEY', ''),
        'public_key' => env('XENDIT_PUBLIC_KEY', ''),
        'webhook_token' => env('XENDIT_WEBHOOK_TOKEN', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Supported Payment Channels & Expirations
    |--------------------------------------------------------------------------
    |
    | Daftar kanal pembayaran yang dapat dipilih oleh donatur.
    |
    */
    'channels' => [
        'qris' => [
            'name' => 'QRIS (Semua Pembayaran)',
            'category' => 'qris',
            'expiry_minutes' => 15,
            'fee_percentage' => 0.7,
            'fee_fixed' => 0,
            'icon' => 'qr-code',
            'supported_apps' => ['BCA Mobile', 'Livin Mandiri', 'BRImo', 'GoPay', 'OVO', 'DANA', 'ShopeePay', 'LinkAja'],
        ],
        'bca_va' => [
            'name' => 'BCA Virtual Account',
            'category' => 'virtual_account',
            'bank_code' => 'bca',
            'va_prefix' => '12345',
            'expiry_minutes' => 1440, // 24 jam
            'fee_fixed' => 2000,
            'icon' => 'credit-card',
        ],
        'bni_va' => [
            'name' => 'BNI Virtual Account',
            'category' => 'virtual_account',
            'bank_code' => 'bni',
            'va_prefix' => '8808',
            'expiry_minutes' => 1440,
            'fee_fixed' => 2000,
            'icon' => 'credit-card',
        ],
        'bri_va' => [
            'name' => 'BRI Virtual Account (BRIVA)',
            'category' => 'virtual_account',
            'bank_code' => 'bri',
            'va_prefix' => '0123',
            'expiry_minutes' => 1440,
            'fee_fixed' => 2000,
            'icon' => 'credit-card',
        ],
        'mandiri_va' => [
            'name' => 'Mandiri Virtual Account',
            'category' => 'virtual_account',
            'bank_code' => 'mandiri',
            'va_prefix' => '7001',
            'expiry_minutes' => 1440,
            'fee_fixed' => 2000,
            'icon' => 'credit-card',
        ],
        'gopay' => [
            'name' => 'GoPay',
            'category' => 'ewallet',
            'expiry_minutes' => 15,
            'fee_percentage' => 1.5,
            'icon' => 'wallet',
        ],
        'shopeepay' => [
            'name' => 'ShopeePay',
            'category' => 'ewallet',
            'expiry_minutes' => 15,
            'fee_percentage' => 1.5,
            'icon' => 'wallet',
        ],
        'manual_bank_transfer' => [
            'name' => 'Transfer Bank Manual (Cek Otomatis / Bukti)',
            'category' => 'manual_transfer',
            'expiry_minutes' => 1440,
            'fee_fixed' => 0,
            'icon' => 'landmark',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Preset Donation Amounts
    |--------------------------------------------------------------------------
    |
    | Rekomendasi nominal donasi cepat di halaman checkout.
    |
    */
    'preset_amounts' => [
        25000,
        50000,
        100000,
        250000,
        500000,
        1000000,
    ],

];

