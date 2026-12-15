<?php

return [
    // Jatuh tempo SKRD (hari sejak terbit).
    'skrd_jatuh_tempo_hari' => (int) env('SKRD_JATUH_TEMPO_HARI', 7),

    'payment' => [
        'driver' => env('PAYMENT_DRIVER', 'fake'), // fake | midtrans
        'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET'),
        'expiry_minutes' => (int) env('PAYMENT_EXPIRY_MINUTES', 30),
        'midtrans' => [
            'server_key' => env('MIDTRANS_SERVER_KEY'),
            'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        ],
    ],

    // Masa berlaku tautan atur ulang kata sandi (menit).
    'reset_sandi_menit' => (int) env('RESET_SANDI_MENIT', 60),

    'roles' => ['pedagang', 'admin', 'super_admin'],
];
