<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use LZCompressor\LZString;
use RuntimeException;

class VclaimService
{
    /** Kode pengecualian: kredensial vClaim di .env belum diisi. */
    public const ERR_NOT_CONFIGURED = 1001;

    /**
     * Apakah peserta sudah melakukan validasi biometrik pada tanggal pelayanan?
     */
    public function biometrikValid(string $noka, ?string $tanggal = null): bool
    {
        $tanggal ??= now()->format('Y-m-d');

        if (config('services.vclaim.fake')) {
            return $this->fake($noka);
        }

        $cfg = config('services.vclaim');
        foreach (['cons_id', 'secret', 'user_key'] as $k) {
            if (empty($cfg[$k])) {
                throw new RuntimeException("Konfigurasi vClaim belum lengkap: VCLAIM_" . strtoupper($k), self::ERR_NOT_CONFIGURED);
            }
        }

        $path = str_replace(['{noka}', '{tgl}'], [$noka, $tanggal], $cfg['fingerprint_path']);
        $timestamp = (string) time();
        $signature = base64_encode(hash_hmac('sha256', $cfg['cons_id'] . '&' . $timestamp, $cfg['secret'], true));

        $res = Http::timeout(10)
            ->withHeaders([
                'X-cons-id'  => $cfg['cons_id'],
                'X-timestamp' => $timestamp,
                'X-signature' => $signature,
                'user_key'   => $cfg['user_key'],
                'Accept'     => 'application/json',
            ])
            ->get(rtrim($cfg['base_url'], '/') . $path);

        if (!$res->ok()) {
            throw new RuntimeException('vClaim HTTP ' . $res->status());
        }

        $body = $res->json();
        $code = (int) data_get($body, 'metaData.code');
        if ($code !== 200) {
            // Mis. peserta belum pernah divalidasi: anggap belum valid, bukan error.
            return false;
        }

        $data = data_get($body, 'response');
        if (is_string($data)) {
            $data = $this->decrypt($data, $cfg['cons_id'], $cfg['secret'], $timestamp);
        }

        // Respons dokumentasi vClaim: kode "1" = sudah validasi, "0" = belum.
        return (string) data_get($data, 'kode') === '1';
    }

    private function decrypt(string $encrypted, string $consId, string $secret, string $timestamp): array
    {
        $key = $consId . $secret . $timestamp;
        $keyHash = hex2bin(hash('sha256', $key));
        $iv = substr($keyHash, 0, 16);

        $plain = openssl_decrypt(base64_decode($encrypted), 'AES-256-CBC', $keyHash, OPENSSL_RAW_DATA, $iv);
        if ($plain === false) {
            throw new RuntimeException('Gagal mendekripsi respons vClaim.');
        }

        $json = LZString::decompressFromEncodedURIComponent($plain);
        return json_decode($json, true) ?? [];
    }

    /** Mode uji: valid setelah 3 kali pengecekan untuk nomor yang sama. */
    private function fake(string $noka): bool
    {
        $key = 'fake-vclaim-' . $noka;
        $n = (int) Cache::get($key, 0) + 1;
        if ($n >= 3) {
            Cache::forget($key);
            return true;
        }
        Cache::put($key, $n, 300);
        return false;
    }
}
