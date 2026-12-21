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

    // Perilaku halaman anjungan (semua bisa diubah lewat .env).
    'anjungan' => [
        'idle_seconds'     => (int) env('ANJUNGAN_IDLE_SECONDS', 60),     // layar kembali ke awal bila diam
        'done_seconds'     => (int) env('ANJUNGAN_DONE_SECONDS', 20),     // jeda setelah verifikasi berhasil
        'sep_url'          => env('ANJUNGAN_SEP_URL', 'https://patient-identity-jec.web.app/self-service/registration/'),                // mis. http://server/sep?noka={noka}
        'sep_auto_seconds' => (int) env('ANJUNGAN_SEP_AUTO_SECONDS', 2),  // 0 = hanya tombol, tanpa otomatis
        // manual = pasien menekan "Saya sudah selesai" | vclaim = otomatis lewat pengecekan vClaim (butuh kredensial)
        'verify_mode'      => env('ANJUNGAN_VERIFY_MODE', 'manual'),
        'umum_url'         => env('ANJUNGAN_UMUM_URL', 'https://patient-identity-jec.web.app/self-service/registration'), // kartu Umum / Asuransi
        'janji_url'        => env('ANJUNGAN_JANJI_URL', 'https://patient-identity-jec.web.app/self-service/appointment'), // kartu Janji temu
        'nik_aktif'        => (bool) env('ANJUNGAN_NIK_AKTIF', false),    // kartu "Pasien Baru" (cari NIK). Nonaktif: tampil "Segera Hadir", tak bisa dibuka. Aktifkan setelah API SIMRS tersedia (cariNik() di blade)
        'sep_mode'         => env('ANJUNGAN_SEP_MODE', 'embed'),          // embed = tampil di dalam halaman | redirect = pindah halaman
        'version' => '1.7.1', // versi halaman anjungan (tampil kecil di pojok kiri bawah); samakan dengan rilis
        'staff_pin'        => env('ANJUNGAN_STAFF_PIN', ''),              // PIN untuk membuka tombol petugas (tekan lama logo 3 detik); kosong = tanpa PIN
        'sep_max_seconds'  => (int) env('ANJUNGAN_SEP_MAX_SECONDS', 600), // batas waktu mode embed, lalu kembali ke awal
        'lang'             => env('ANJUNGAN_LANG', 'id'),                 // id | en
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
