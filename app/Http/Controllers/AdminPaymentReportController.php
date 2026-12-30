<?php

namespace App\Http\Controllers;

use App\Support\UtcOrderDate;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AdminPaymentReportController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->resolveFilters($request);
        if ($filters instanceof \Illuminate\Http\RedirectResponse) {
            return $filters;
        }

        $baseQuery = $this->transactionQuery($filters);

        $summary = $this->paymentSummary($baseQuery);

        $statusCounts = (clone $baseQuery)
            ->select('status_bayar')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status_bayar')
            ->orderBy('status_bayar')
            ->get();

        $dailyExpression = UtcOrderDate::periodExpression(
            'daily',
            'pesanan.tgl_pesanan'
        );
        $dailyCounts = (clone $baseQuery)
            ->selectRaw("{$dailyExpression} as date_key, COUNT(*) as total")
            ->groupByRaw($dailyExpression)
            ->orderBy('date_key')
            ->pluck('total', 'date_key');

        $chartLabels = [];
        $chartTransactionCounts = [];
        $cursor = $filters['start_date']->copy()->startOfDay();
        $lastDate = $filters['end_date']->copy()->startOfDay();

        while ($cursor->lte($lastDate)) {
            $dateKey = $cursor->toDateString();
            $chartLabels[] = $cursor->locale('id')->translatedFormat('d M');
            $chartTransactionCounts[] = (int) ($dailyCounts[$dateKey] ?? 0);
            $cursor->addDay();
        }

        $transactions = (clone $baseQuery)
            ->leftJoin('users', 'pesanan.id_user', '=', 'users.id_user')
            ->select(
                'pesanan.id_pesanan',
                'pesanan.midtrans_order_id',
                'pesanan.tgl_pesanan',
                'pesanan.metode_bayar',
                'pesanan.total_harga',
                'pesanan.status_bayar',
                'users.nama as nama_pelanggan'
            )
            ->orderByDesc('pesanan.tgl_pesanan')
            ->orderByDesc('pesanan.id_pesanan')
            ->paginate(15)
            ->withQueryString();

        return view('admin.reports.payment-gateway', compact(
            'filters',
            'summary',
            'statusCounts',
            'chartLabels',
            'chartTransactionCounts',
            'transactions'
        ));
    }

    public function show($id)
    {
        $transaction = DB::table('pesanan')
            ->leftJoin('users', 'pesanan.id_user', '=', 'users.id_user')
            ->whereNotNull('pesanan.midtrans_order_id')
            ->where('pesanan.midtrans_order_id', '!=', '')
            ->where('pesanan.id_pesanan', $id)
            ->select(
                'pesanan.id_pesanan',
                'pesanan.midtrans_order_id',
                'pesanan.tgl_pesanan',
                'pesanan.metode_bayar',
                'pesanan.total_harga',
                'pesanan.status_bayar',
                'users.nama as nama_pelanggan',
                'users.email as email_pelanggan'
            )
            ->first();

        abort_if(!$transaction, 404);

        return view('admin.reports.payment-gateway-show', compact('transaction'));
    }

    public function export(Request $request)
    {
        $filters = $this->resolveFilters($request);
        if ($filters instanceof \Illuminate\Http\RedirectResponse) {
            return $filters;
        }

        $baseQuery = $this->transactionQuery($filters);
        $summary = $this->paymentSummary($baseQuery);

        $filename = \sprintf(
            'stepup-payment-gateway-%s-%s.csv',
            $filters['start_date']->format('Ymd'),
            $filters['end_date']->format('Ymd')
        );

        return response()->streamDownload(function () use (
            $baseQuery,
            $filters,
            $summary
        ) {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");

            $rows = [
                ['Laporan Payment Gateway StepUp'],
                ['Tanggal pesanan mulai', $filters['start_date']->toDateString()],
                ['Tanggal pesanan akhir', $filters['end_date']->toDateString()],
                ['Metode pembayaran', $filters['payment_method'] ?? 'Semua'],
                ['Status pembayaran', $filters['payment_status'] ?? 'Semua'],
                ['Catatan', 'Midtrans Order ID bukan ID transaksi eksternal. ID transaksi eksternal dan data settlement tidak tersimpan.'],
                [],
                ['Ringkasan'],
                ['Total catatan Midtrans', (int) $summary->total_transactions],
                ['Pembayaran berhasil (Lunas)', (int) $summary->successful_transactions],
                ['Menunggu pembayaran (Pending)', (int) $summary->pending_transactions],
                ['Pembayaran gagal (Gagal)', (int) $summary->failed_transactions],
                ['Nominal tercatat Lunas', (float) $summary->paid_amount],
                [],
                [
                    'ID transaksi eksternal (tidak tersimpan)',
                    'Midtrans Order ID',
                    'ID pesanan StepUp',
                    'Pelanggan',
                    'Tanggal pesanan',
                    'Metode pembayaran tercatat',
                    'Nominal pesanan',
                    'Status pembayaran internal',
                    'Informasi settlement eksternal',
                ],
            ];

            foreach ($rows as $row) {
                fputcsv(
                    $stream,
                    array_map($this->safeCsvCell(...), $row),
                    ',',
                    '"',
                    ''
                );
            }

            $exportRows = (clone $baseQuery)
                ->leftJoin('users', 'pesanan.id_user', '=', 'users.id_user')
                ->select(
                    'pesanan.id_pesanan',
                    'pesanan.midtrans_order_id',
                    'pesanan.tgl_pesanan',
                    'pesanan.metode_bayar',
                    'pesanan.total_harga',
                    'pesanan.status_bayar',
                    'users.nama as nama_pelanggan'
                )
                ->orderByDesc('pesanan.tgl_pesanan')
                ->orderByDesc('pesanan.id_pesanan')
                ->cursor();

            foreach ($exportRows as $row) {
                fputcsv($stream, [
                    '',
                    $this->safeCsvCell($row->midtrans_order_id),
                    '#SU-' . str_pad($row->id_pesanan, 6, '0', STR_PAD_LEFT),
                    $this->safeCsvCell($row->nama_pelanggan ?? ''),
                    UtcOrderDate::format($row->tgl_pesanan),
                    $this->paymentMethodLabel($row->metode_bayar),
                    (float) $row->total_harga,
                    $this->safeCsvCell($row->status_bayar),
                    'Tidak tersimpan',
                ], ',', '"', '');
            }

            fclose($stream);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function resolveFilters(Request $request)
    {
        $validator = Validator::make($request->query(), [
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
            'payment_method' => [
                'nullable',
                'in:transfer_bank,ewallet',
            ],
            'payment_status' => [
                'nullable',
                'in:Pending,Lunas,Gagal,Perlu Pemeriksaan',
            ],
            'midtrans_order_id' => ['nullable', 'string', 'max:50'],
            'order_id' => [
                'nullable',
                'string',
                'max:50',
                'regex:/^(?:#?SU-)?[0-9]+$/i',
            ],
        ], [
            'start_date.date_format' => 'Format tanggal mulai tidak valid.',
            'start_date.before_or_equal' => 'Tanggal mulai tidak boleh setelah hari ini.',
            'end_date.date_format' => 'Format tanggal akhir tidak valid.',
            'end_date.before_or_equal' => 'Tanggal akhir tidak boleh setelah hari ini.',
            'payment_method.in' => 'Metode pembayaran tidak valid untuk laporan Midtrans.',
            'payment_status.in' => 'Status pembayaran tidak valid.',
            'order_id.regex' => 'Masukkan ID pesanan angka atau format #SU-000001.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('admin.payment-report.index')
                ->withErrors($validator)
                ->withInput($request->query());
        }

        $validated = $validator->validated();
        $endDate = isset($validated['end_date'])
            ? Carbon::parse($validated['end_date'])
            : Carbon::today();
        $startDate = isset($validated['start_date'])
            ? Carbon::parse($validated['start_date'])
            : $endDate->copy()->startOfMonth();

        if ($startDate->gt($endDate)) {
            return redirect()->route('admin.payment-report.index')
                ->withErrors([
                    'end_date' => 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.',
                ])
                ->withInput($request->query());
        }

        if ($startDate->diffInDays($endDate) > 365) {
            return redirect()->route('admin.payment-report.index')
                ->withErrors([
                    'start_date' => 'Rentang laporan maksimal 366 hari.',
                ])
                ->withInput($request->query());
        }

        $orderId = $validated['order_id'] ?? null;
        if ($orderId !== null) {
            $orderId = preg_replace('/^#?SU-/i', '', $orderId);
        }

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'payment_method' => $validated['payment_method'] ?? null,
            'payment_status' => $validated['payment_status'] ?? null,
            'midtrans_order_id' => isset($validated['midtrans_order_id'])
                ? (trim($validated['midtrans_order_id']) ?: null)
                : null,
            'order_id' => $orderId,
        ];
    }

    private function transactionQuery(array $filters)
    {
        [$startAt, $endAt] = UtcOrderDate::utcRange(
            $filters['start_date'],
            $filters['end_date']
        );
        $query = DB::table('pesanan')
            ->whereNotNull('pesanan.midtrans_order_id')
            ->where('pesanan.midtrans_order_id', '!=', '')
            ->whereBetween('pesanan.tgl_pesanan', [$startAt, $endAt]);

        if ($filters['payment_method']) {
            $methods = $filters['payment_method'] === 'transfer_bank'
                ? ['transfer_bank', 'bank_transfer']
                : [$filters['payment_method']];

            $query->whereIn('pesanan.metode_bayar', $methods);
        }

        if ($filters['payment_status']) {
            $query->where('pesanan.status_bayar', $filters['payment_status']);
        }

        if ($filters['midtrans_order_id']) {
            $query->where(
                'pesanan.midtrans_order_id',
                'like',
                '%' . $filters['midtrans_order_id'] . '%'
            );
        }

        if ($filters['order_id'] !== null) {
            $query->where('pesanan.id_pesanan', (int) $filters['order_id']);
        }

        return $query;
    }

    private function paymentSummary($baseQuery)
    {
        return (clone $baseQuery)
            ->selectRaw('COUNT(*) as total_transactions')
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN pesanan.status_bayar = 'Lunas' THEN 1 ELSE 0 END), 0) as successful_transactions"
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN pesanan.status_bayar = 'Pending' THEN 1 ELSE 0 END), 0) as pending_transactions"
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN pesanan.status_bayar = 'Gagal' THEN 1 ELSE 0 END), 0) as failed_transactions"
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN pesanan.status_bayar = 'Lunas' THEN pesanan.total_harga ELSE 0 END), 0) as paid_amount"
            )
            ->first();
    }

    private function paymentMethodLabel(?string $method): string
    {
        return match ($method) {
            'transfer_bank', 'bank_transfer' => 'Transfer bank',
            'ewallet' => 'E-wallet',
            'cod' => 'COD',
            default => 'Tidak tersedia',
        };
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
