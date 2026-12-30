<?php

namespace App\Http\Controllers;

use App\Support\UtcOrderDate;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AdminSalesReportController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->resolveFilters($request);
        if ($filters instanceof \Illuminate\Http\RedirectResponse) {
            return $filters;
        }

        $report = $this->buildReport($filters);

        return view('admin.reports.sales', compact(
            'report',
            'filters'
        ));
    }

    public function export(Request $request)
    {
        $filters = $this->resolveFilters($request);
        if ($filters instanceof \Illuminate\Http\RedirectResponse) {
            return $filters;
        }

        $report = $this->buildReport($filters);
        $filename = \sprintf(
            'stepup-sales-report-%s-%s.csv',
            $filters['start_date']->format('Ymd'),
            $filters['end_date']->format('Ymd')
        );

        return response()->streamDownload(function () use ($report, $filters) {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");

            $rows = [
                ['Laporan Penjualan StepUp'],
                ['Periode', $filters['period'] === 'daily' ? 'Harian' : 'Bulanan'],
                ['Tanggal mulai', $filters['start_date']->toDateString()],
                ['Tanggal akhir', $filters['end_date']->toDateString()],
                [],
                ['Ringkasan'],
                ['Total pendapatan', $report['summary']->total_revenue],
                ['Jumlah pesanan lunas', $report['summary']->order_count],
                ['Produk terjual', $report['summary']->products_sold],
                ['Rata-rata nilai pesanan', $report['summary']->average_order_value],
                [],
                ['Rekap Penjualan'],
                ['Tanggal/Periode', 'Jumlah Pesanan', 'Produk Terjual', 'Total Pendapatan'],
            ];

            foreach ($report['period_rows'] as $row) {
                $rows[] = [
                    $row->label,
                    $row->order_count,
                    $row->products_sold,
                    $row->revenue,
                ];
            }

            $rows[] = [];
            $rows[] = ['Produk Terlaris'];
            $rows[] = [
                'Ranking',
                'Nama Produk',
                'Harga Satuan Rata-rata',
                'Jumlah Terjual',
                'Total Pendapatan Produk',
            ];

            foreach ($report['top_products'] as $index => $product) {
                $rows[] = [
                    $index + 1,
                    $product->nama_sepatu,
                    $product->average_unit_price,
                    $product->units_sold,
                    $product->product_revenue,
                ];
            }

            foreach ($rows as $row) {
                fputcsv(
                    $stream,
                    array_map($this->safeCsvCell(...), $row),
                    ',',
                    '"',
                    ''
                );
            }

            fclose($stream);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function resolveFilters(Request $request)
    {
        $validator = Validator::make($request->query(), [
            'period' => ['nullable', 'in:daily,monthly'],
            'start_date' => [
                'nullable',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],
            'end_date' => [
                'nullable',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],
        ], [
            'period.in' => 'Periode laporan tidak valid.',
            'start_date.date_format' => 'Format tanggal mulai tidak valid.',
            'start_date.before_or_equal' => 'Tanggal mulai tidak boleh setelah hari ini.',
            'end_date.date_format' => 'Format tanggal akhir tidak valid.',
            'end_date.before_or_equal' => 'Tanggal akhir tidak boleh setelah hari ini.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('admin.sales-report.index')
                ->withErrors($validator)
                ->withInput($request->query());
        }

        $validated = $validator->validated();
        $period = $validated['period'] ?? 'daily';
        $endDate = isset($validated['end_date'])
            ? Carbon::parse($validated['end_date'])
            : Carbon::today();
        $startDate = isset($validated['start_date'])
            ? Carbon::parse($validated['start_date'])
            : (
                $period === 'daily'
                    ? $endDate->copy()->startOfMonth()
                    : $endDate->copy()->startOfMonth()->subMonths(11)
            );

        if ($startDate->gt($endDate)) {
            return redirect()->route('admin.sales-report.index')
                ->withErrors([
                    'end_date' => 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.',
                ])
                ->withInput($request->query());
        }

        if ($period === 'daily' && $startDate->diffInDays($endDate) > 365) {
            return redirect()->route('admin.sales-report.index')
                ->withErrors([
                    'start_date' => 'Rentang laporan harian maksimal 366 hari.',
                ])
                ->withInput($request->query());
        }

        if (
            $period === 'monthly' &&
            $startDate->copy()->startOfMonth()->diffInMonths(
                $endDate->copy()->startOfMonth()
            ) > 59
        ) {
            return redirect()->route('admin.sales-report.index')
                ->withErrors([
                    'start_date' => 'Rentang laporan bulanan maksimal 60 bulan.',
                ])
                ->withInput($request->query());
        }

        return [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];
    }

    private function buildReport(array $filters): array
    {
        [$startAt, $endAt] = UtcOrderDate::utcRange(
            $filters['start_date'],
            $filters['end_date']
        );

        $eligibleOrders = DB::table('pesanan')
            ->where('status_bayar', 'Lunas')
            ->where('status_pengiriman', '!=', 'Dibatalkan')
            ->whereBetween('tgl_pesanan', [$startAt, $endAt]);

        $summary = (clone $eligibleOrders)
            ->selectRaw('COUNT(*) as order_count')
            ->selectRaw('COALESCE(SUM(total_harga), 0) as total_revenue')
            ->selectRaw('COALESCE(AVG(total_harga), 0) as average_order_value')
            ->first();

        $summary->order_count = (int) $summary->order_count;
        $summary->total_revenue = (float) $summary->total_revenue;
        $summary->average_order_value = (float) $summary->average_order_value;
        $summary->products_sold = (int) $this->eligibleDetails($startAt, $endAt)
            ->sum('detail_pesanan.jumlah');

        $periodExpression = $this->periodExpression($filters['period'], 'tgl_pesanan');
        $salesByPeriod = (clone $eligibleOrders)
            ->selectRaw(
                "{$periodExpression} as period_key, COUNT(*) as order_count, COALESCE(SUM(total_harga), 0) as revenue"
            )
            ->groupByRaw($periodExpression)
            ->orderBy('period_key')
            ->get()
            ->keyBy('period_key');

        $detailsPeriodExpression = $this->periodExpression(
            $filters['period'],
            'pesanan.tgl_pesanan'
        );
        $productsByPeriod = $this->eligibleDetails($startAt, $endAt)
            ->selectRaw(
                "{$detailsPeriodExpression} as period_key, COALESCE(SUM(detail_pesanan.jumlah), 0) as products_sold"
            )
            ->groupByRaw($detailsPeriodExpression)
            ->pluck('products_sold', 'period_key');

        $periodRows = $salesByPeriod->map(function ($sales) use (
            $productsByPeriod,
            $filters
        ) {
            $periodKey = (string) $sales->period_key;
            $labelDate = $filters['period'] === 'daily'
                ? Carbon::parse($periodKey)
                : Carbon::parse($periodKey . '-01');

            return (object) [
                'period_key' => $periodKey,
                'label' => $filters['period'] === 'daily'
                    ? $labelDate->locale('id')->translatedFormat('d M Y')
                    : $labelDate->locale('id')->translatedFormat('M Y'),
                'order_count' => (int) $sales->order_count,
                'products_sold' => (int) ($productsByPeriod[$periodKey] ?? 0),
                'revenue' => (float) $sales->revenue,
            ];
        })->values();

        $periodRowsByKey = $periodRows->keyBy('period_key');
        $chartLabels = [];
        $chartOrderCounts = [];
        $chartProductCounts = [];
        $chartRevenue = [];
        $cursor = $filters['period'] === 'daily'
            ? $filters['start_date']->copy()->startOfDay()
            : $filters['start_date']->copy()->startOfMonth();
        $periodEnd = $filters['period'] === 'daily'
            ? $filters['end_date']->copy()->startOfDay()
            : $filters['end_date']->copy()->startOfMonth();

        while ($cursor->lte($periodEnd)) {
            $periodKey = $filters['period'] === 'daily'
                ? $cursor->format('Y-m-d')
                : $cursor->format('Y-m');
            $row = $periodRowsByKey->get($periodKey);

            $chartLabels[] = $filters['period'] === 'daily'
                ? $cursor->locale('id')->translatedFormat('d M')
                : $cursor->locale('id')->translatedFormat('M Y');
            $chartOrderCounts[] = $row ? $row->order_count : 0;
            $chartProductCounts[] = $row ? $row->products_sold : 0;
            $chartRevenue[] = $row ? $row->revenue : 0;

            $filters['period'] === 'daily'
                ? $cursor->addDay()
                : $cursor->addMonth();
        }

        $topProducts = $this->eligibleDetails($startAt, $endAt)
            ->join(
                'produk_sepatu',
                'detail_pesanan.id_produk',
                '=',
                'produk_sepatu.id_produk'
            )
            ->select(
                'produk_sepatu.id_produk',
                'produk_sepatu.nama_sepatu',
                'produk_sepatu.gambar'
            )
            ->selectRaw('SUM(detail_pesanan.jumlah) as units_sold')
            ->selectRaw('SUM(detail_pesanan.subtotal) as product_revenue')
            ->selectRaw(
                'CASE WHEN SUM(detail_pesanan.jumlah) = 0 THEN 0 ELSE (SUM(detail_pesanan.harga_satuan * detail_pesanan.jumlah) * 1.0) / SUM(detail_pesanan.jumlah) END as average_unit_price'
            )
            ->groupBy(
                'produk_sepatu.id_produk',
                'produk_sepatu.nama_sepatu',
                'produk_sepatu.gambar'
            )
            ->orderByDesc('units_sold')
            ->orderByDesc('product_revenue')
            ->limit(10)
            ->get();

        return [
            'summary' => $summary,
            'period_rows' => $periodRows,
            'top_products' => $topProducts,
            'chart_labels' => $chartLabels,
            'chart_order_counts' => $chartOrderCounts,
            'chart_product_counts' => $chartProductCounts,
            'chart_revenue' => $chartRevenue,
        ];
    }

    private function eligibleDetails(Carbon $startAt, Carbon $endAt)
    {
        return DB::table('detail_pesanan')
            ->join(
                'pesanan',
                'detail_pesanan.id_pesanan',
                '=',
                'pesanan.id_pesanan'
            )
            ->where('pesanan.status_bayar', 'Lunas')
            ->where('pesanan.status_pengiriman', '!=', 'Dibatalkan')
            ->whereBetween('pesanan.tgl_pesanan', [$startAt, $endAt]);
    }

    private function periodExpression(string $period, string $column): string
    {
        return UtcOrderDate::periodExpression($period, $column);
    }

    private function safeCsvCell($value)
    {
        if (
            \is_string($value) &&
            preg_match('/^[\t\r ]*[=+\-@]/', $value)
        ) {
            return "'" . $value;
        }

        return $value;
    }
}
