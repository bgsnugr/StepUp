<?php

namespace App\Http\Controllers;

use App\Models\ProdukSepatu;
use App\Support\UtcOrderDate;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        $validator = Validator::make($request->query(), [
            'period' => ['nullable', 'in:daily,monthly'],
            'start_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], [
            'period.in' => 'Periode grafik tidak valid.',
            'start_date.date_format' => 'Format tanggal mulai tidak valid.',
            'start_date.before_or_equal' => 'Tanggal mulai tidak boleh setelah hari ini.',
            'end_date.date_format' => 'Format tanggal akhir tidak valid.',
            'end_date.before_or_equal' => 'Tanggal akhir tidak boleh setelah hari ini.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('admin.dashboard')
                ->withErrors($validator)
                ->withInput($request->query());
        }

        $filters = $validator->validated();
        $period = $filters['period'] ?? 'daily';
        $endDate = isset($filters['end_date'])
            ? Carbon::parse($filters['end_date'])
            : Carbon::today();

        $defaultStartDate = $period === 'daily'
            ? $endDate->copy()->startOfMonth()
            : $endDate->copy()->startOfMonth()->subMonths(11);

        $startDate = isset($filters['start_date'])
            ? Carbon::parse($filters['start_date'])
            : $defaultStartDate;

        if ($startDate->gt($endDate)) {
            return redirect()->route('admin.dashboard')
                ->withErrors([
                    'end_date' => 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.',
                ])
                ->withInput($request->query());
        }

        if (
            $period === 'daily' &&
            $startDate->diffInDays($endDate) > 365
        ) {
            return redirect()->route('admin.dashboard')
                ->withErrors([
                    'start_date' => 'Rentang grafik harian maksimal 366 hari.',
                ])
                ->withInput($request->query());
        }

        if (
            $period === 'monthly' &&
            $startDate->copy()->startOfMonth()->diffInMonths(
                $endDate->copy()->startOfMonth()
            ) > 59
        ) {
            return redirect()->route('admin.dashboard')
                ->withErrors([
                    'start_date' => 'Rentang grafik bulanan maksimal 60 bulan.',
                ])
                ->withInput($request->query());
        }

        $ringkasanPesanan = DB::table('pesanan')
            ->selectRaw('COUNT(*) as jumlah_pesanan')
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN status_bayar = 'Lunas' AND status_pengiriman != 'Dibatalkan' THEN total_harga ELSE 0 END), 0) as total_pendapatan"
            )
            ->first();

        $totalPesanan = (int) $ringkasanPesanan->jumlah_pesanan;
        $totalPendapatan = $ringkasanPesanan->total_pendapatan;

        $produkTerjual = DB::table('detail_pesanan')
            ->join(
                'pesanan',
                'detail_pesanan.id_pesanan',
                '=',
                'pesanan.id_pesanan'
            )
            ->join(
                'produk_sepatu',
                'detail_pesanan.id_produk',
                '=',
                'produk_sepatu.id_produk'
            )
            ->where('pesanan.status_bayar', 'Lunas')
            ->where('pesanan.status_pengiriman', '!=', 'Dibatalkan')
            ->sum('detail_pesanan.jumlah');

        $periodeSql = UtcOrderDate::periodExpression(
            $period,
            'tgl_pesanan'
        );
        [$startAt, $endAt] = UtcOrderDate::utcRange($startDate, $endDate);

        $dataPendapatan = DB::table('pesanan')
            ->selectRaw(
                "{$periodeSql} as periode, SUM(total_harga) as pendapatan"
            )
            ->where('status_bayar', 'Lunas')
            ->where('status_pengiriman', '!=', 'Dibatalkan')
            ->whereBetween('tgl_pesanan', [$startAt, $endAt])
            ->groupByRaw($periodeSql)
            ->orderBy('periode')
            ->pluck('pendapatan', 'periode');

        $labelGrafik = [];
        $nilaiGrafik = [];
        $cursor = $period === 'daily'
            ? $startDate->copy()->startOfDay()
            : $startDate->copy()->startOfMonth();
        $periodeAkhir = $period === 'daily'
            ? $endDate->copy()->startOfDay()
            : $endDate->copy()->startOfMonth();

        while ($cursor->lte($periodeAkhir)) {
            $periode = $period === 'daily'
                ? $cursor->format('Y-m-d')
                : $cursor->format('Y-m');

            $labelGrafik[] = $period === 'daily'
                ? $cursor->locale('id')->translatedFormat('d M')
                : $cursor->locale('id')->translatedFormat('M Y');
            $nilaiGrafik[] = (float) ($dataPendapatan[$periode] ?? 0);

            if ($period === 'daily') {
                $cursor->addDay();
            } else {
                $cursor->addMonth();
            }
        }

        $pesananTerbaru = DB::table('pesanan')
            ->leftJoin(
                'users',
                'pesanan.id_user',
                '=',
                'users.id_user'
            )
            ->select(
                'pesanan.id_pesanan',
                'pesanan.tgl_pesanan',
                'pesanan.total_harga',
                'pesanan.status_bayar',
                'pesanan.status_pengiriman',
                'users.nama as nama_pelanggan'
            )
            ->orderByDesc('pesanan.tgl_pesanan')
            ->orderByDesc('pesanan.id_pesanan')
            ->limit(6)
            ->get();

        $produkTerlaris = ProdukSepatu::query()
            ->join(
                'detail_pesanan',
                'produk_sepatu.id_produk',
                '=',
                'detail_pesanan.id_produk'
            )
            ->join(
                'pesanan',
                'detail_pesanan.id_pesanan',
                '=',
                'pesanan.id_pesanan'
            )
            ->where('pesanan.status_bayar', 'Lunas')
            ->where('pesanan.status_pengiriman', '!=', 'Dibatalkan')
            ->select(
                'produk_sepatu.id_produk',
                'produk_sepatu.nama_sepatu',
                'produk_sepatu.gambar',
                'produk_sepatu.harga'
            )
            ->selectRaw('SUM(detail_pesanan.jumlah) as jumlah_terjual')
            ->groupBy(
                'produk_sepatu.id_produk',
                'produk_sepatu.nama_sepatu',
                'produk_sepatu.gambar',
                'produk_sepatu.harga'
            )
            ->orderByDesc('jumlah_terjual')
            ->limit(5)
            ->get();

        $produkTeratas = $produkTerlaris->first();

        return view('admin.dashboard', compact(
            'totalPesanan',
            'totalPendapatan',
            'produkTerjual',
            'produkTerlaris',
            'produkTeratas',
            'pesananTerbaru',
            'labelGrafik',
            'nilaiGrafik',
            'period',
            'startDate',
            'endDate'
        ));
    }
}
