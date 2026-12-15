<?php

use App\Services\VclaimService;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/biometrik');
});

// Halaman uji: input nomor BPJS lalu panggil AutoBiometrik di PC ini.
Route::get('/biometrik', function () {
    return view('biometrik', [
        // Alamat AutoBiometrik (berjalan di PC petugas, bukan di server).
        'bioUrl' => config('services.autobiometrik.url', 'http://127.0.0.1:5000'),
    ]);
});

// Dipanggil berkala oleh halaman untuk auto-close: sudah valid atau belum?
// Di aplikasi sebenarnya, pasang middleware login (mis. ->middleware('auth')).
Route::get('/biometrik/status/{noka}', function (string $noka, VclaimService $vclaim) {
    if (!preg_match('/^\d{13}$/', $noka)) {
        return response()->json(['valid' => false, 'message' => 'Nomor BPJS tidak valid.'], 422);
    }

    try {
        return response()->json(['valid' => $vclaim->biometrikValid($noka)]);
    } catch (Throwable $e) {
        report($e);
        return response()->json(['valid' => false, 'error' => true, 'message' => $e->getMessage()], 502);
    }
})->where('noka', '[0-9]+');
