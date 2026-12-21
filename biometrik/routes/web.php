<?php

use App\Services\VclaimService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/biometrik');
});

// Halaman uji: input nomor BPJS lalu panggil AutoBiometrik di PC ini.
Route::get('/biometrik', function () {
    return view('biometrik', [
        // Alamat AutoBiometrik (berjalan di PC petugas, bukan di server).
        'bioUrl' => config('services.autobiometrik.url', 'http://127.0.0.1:5000'),
        'cfg' => [
            'idle'    => max(0, (int) config('services.anjungan.idle_seconds')),
            'done'    => max(0, (int) config('services.anjungan.done_seconds')),
            'sepUrl'  => (string) config('services.anjungan.sep_url'),
            'sepAuto' => max(0, (int) config('services.anjungan.sep_auto_seconds')),
            'verifyMode' => config('services.anjungan.verify_mode') === 'vclaim' ? 'vclaim' : 'manual',
            'umumUrl' => (string) (config('services.anjungan.umum_url') ?: config('services.anjungan.sep_url')),
            'staffPin' => preg_replace('/\D/', '', (string) config('services.anjungan.staff_pin')),
            'janjiUrl' => (string) config('services.anjungan.janji_url'),
            'nikAktif' => (bool) config('services.anjungan.nik_aktif'),
            'sepMode' => config('services.anjungan.sep_mode') === 'redirect' ? 'redirect' : 'embed',
            'sepMax'  => max(30, (int) config('services.anjungan.sep_max_seconds')),
            'lang'    => config('services.anjungan.lang') === 'en' ? 'en' : 'id',
            'fake'    => (bool) config('services.vclaim.fake'),
        ],
    ]);
});

// Pasien menekan "Minta bantuan petugas". Dicatat di log (tanpa data pribadi) agar petugas bisa menelusuri.
Route::post('/biometrik/bantuan', function (Request $request) {
    Log::warning('Anjungan: pasien meminta bantuan petugas', [
        'metode' => substr((string) $request->input('metode'), 0, 20),
        'gagal'  => (int) $request->input('gagal'),
        'kode'   => substr((string) $request->input('kode'), 0, 8),
    ]);
    return response()->json(['ok' => true]);
})->middleware('throttle:6,1');

// Dipanggil berkala oleh halaman untuk auto-close: sudah valid atau belum?
// Di aplikasi sebenarnya, pasang middleware login (mis. ->middleware('auth')).
Route::get('/biometrik/status/{noka}', function (string $noka, VclaimService $vclaim) {
    if (!preg_match('/^\d{13}$/', $noka)) {
        return response()->json(['valid' => false, 'code' => 'bad_number'], 422);
    }

    try {
        return response()->json(['valid' => $vclaim->biometrikValid($noka)]);
    } catch (Throwable $e) {
        report($e);
        // Rincian teknis hanya di log; pasien hanya menerima kode umum.
        $code = $e->getCode() === VclaimService::ERR_NOT_CONFIGURED ? 'not_configured' : 'unreachable';
        return response()->json(['valid' => false, 'error' => true, 'code' => $code], 502);
    }
})->where('noka', '[0-9]+');
