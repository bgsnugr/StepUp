<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class WilayahController extends Controller
{
    private const BASE_URL = 'https://wilayah.id/api';

    /**
     * Mengambil data wilayah melalui server Laravel.
     */
    private function ambilData(string $path)
    {
        try {
            $data = Cache::remember(
                'wilayah_' . md5($path),
                now()->addDay(),
                function () use ($path) {

                    $response = Http::timeout(20)
                        ->get(self::BASE_URL . '/' . $path);

                    $response->throw();

                    return $response->json('data') ?? [];
                }
            );

            return response()->json([
                'data' => $data,
            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'message' => 'Gagal mengambil data wilayah. Silakan coba kembali.',
            ], 502);
        }
    }

    /**
     * Daftar provinsi.
     */
    public function provinces()
    {
        return $this->ambilData('provinces.json');
    }

    /**
     * Daftar kabupaten/kota berdasarkan provinsi.
     */
    public function regencies(string $code)
    {
        if (!preg_match('/^\d{2}$/', $code)) {
            return response()->json([
                'message' => 'Kode provinsi tidak valid.',
            ], 422);
        }

        return $this->ambilData("regencies/{$code}.json");
    }

    /**
     * Daftar kecamatan berdasarkan kabupaten/kota.
     */
    public function districts(string $code)
    {
        if (!preg_match('/^\d{2}\.\d{2}$/', $code)) {
            return response()->json([
                'message' => 'Kode kabupaten/kota tidak valid.',
            ], 422);
        }

        return $this->ambilData("districts/{$code}.json");
    }

    /**
     * Daftar desa/kelurahan berdasarkan kecamatan.
     */
    public function villages(string $code)
    {
        if (!preg_match('/^\d{2}\.\d{2}\.\d{2}$/', $code)) {
            return response()->json([
                'message' => 'Kode kecamatan tidak valid.',
            ], 422);
        }

        return $this->ambilData("villages/{$code}.json");
    }
}
