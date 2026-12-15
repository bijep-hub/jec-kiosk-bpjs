<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // AutoBiometrik berjalan di PC petugas (bukan di server).
    'autobiometrik' => [
        'url' => env('AUTOBIOMETRIK_URL', 'http://127.0.0.1:5000'),
    ],

    // Kredensial vClaim dari BPJS. Isi lewat .env, jangan ditaruh di JavaScript.
    'vclaim' => [
        'base_url' => env('VCLAIM_BASE_URL', 'https://apijkn-dev.bpjs-kesehatan.go.id/vclaim-rest-dev'),
        'cons_id'  => env('VCLAIM_CONS_ID'),
        'secret'   => env('VCLAIM_SECRET'),
        'user_key' => env('VCLAIM_USER_KEY'),
        // Path pengecekan validasi biometrik. Cocokkan dengan dokumentasi vClaim Anda.
        'fingerprint_path' => env('VCLAIM_FINGERPRINT_PATH', '/SEP/FingerPrint/Peserta/{noka}/TglPelayanan/{tgl}'),
        // true = mode uji tanpa BPJS: dianggap valid setelah 3 kali cek.
        'fake'     => env('VCLAIM_FAKE', false),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
