<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Support\UtcOrderDate;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminOrderController extends Controller
{
    /**
     * Menampilkan daftar pesanan.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'order_status' => [
                'nullable',
                'in:pending,processing,shipped,completed,cancelled',
            ],
            'order_number' => ['nullable', 'string', 'max:100'],
            'customer' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'payment' => [
                'nullable',
                'in:Pending,Lunas,Gagal,Perlu Pemeriksaan',
            ],
            'shipping' => [
                'nullable',
                'in:Diproses,Dikirim,Selesai,Dibatalkan',
            ],
            'status' => [
                'nullable',
                'in:Diproses,Dikirim,Selesai,Dibatalkan',
            ],
        ]);

        $query = Pesanan::with([
            'user',
            'detailPesanan.produk',
        ])->withCount('detailPesanan');

        if (!empty($filters['order_number'])) {
            $orderNumber = trim($filters['order_number']);
            $orderIdCandidate = preg_replace('/^#?SU-/i', '', $orderNumber);

            $query->where(function ($orderQuery) use ($orderNumber, $orderIdCandidate) {
                if (ctype_digit($orderIdCandidate)) {
                    $orderQuery->where(
                        'id_pesanan',
                        (int) $orderIdCandidate
                    )->orWhere(
                            'midtrans_order_id',
                            'like',
                            "%{$orderNumber}%"
                        );
                } else {
                    $orderQuery->where(
                        'midtrans_order_id',
                        'like',
                        "%{$orderNumber}%"
                    );
                }
            });
        }

        if (!empty($filters['customer'])) {
            $customer = trim($filters['customer']);

            $query->whereHas('user', function ($userQuery) use ($customer) {
                $userQuery->where('nama', 'like', "%{$customer}%")
                    ->orWhere('email', 'like', "%{$customer}%");
            });
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($searchQuery) use ($search) {
                if (ctype_digit($search)) {
                    $searchQuery->where('id_pesanan', (int) $search);
                }

                $searchQuery->orWhereHas(
                    'user',
                    function ($userQuery) use ($search) {
                        $userQuery->where('nama', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    }
                )->orWhere(
                        'midtrans_order_id',
                        'like',
                        "%{$search}%"
                    );
            });
        }

        if (!empty($filters['date'])) {
            $date = Carbon::parse($filters['date']);
            [$startAt, $endAt] = UtcOrderDate::utcRange($date, $date);
            $query->whereBetween('tgl_pesanan', [$startAt, $endAt]);
        }

        if (!empty($filters['payment'])) {
            $query->where('status_bayar', $filters['payment']);
        }

        if (!empty($filters['shipping'] ?? $filters['status'] ?? null)) {
            $query->where(
                'status_pengiriman',
                $filters['shipping'] ?? $filters['status']
            );
        }

        if (!empty($filters['order_status'])) {
            switch ($filters['order_status']) {
                case 'pending':
                    $query->where('status_bayar', 'Pending');
                    break;
                case 'processing':
                    $query->where('status_bayar', 'Lunas')
                        ->where('status_pengiriman', 'Diproses');
                    break;
                case 'shipped':
                    $query->where('status_pengiriman', 'Dikirim');
                    break;
                case 'completed':
                    $query->where('status_pengiriman', 'Selesai');
                    break;
                case 'cancelled':
                    $query->where('status_pengiriman', 'Dibatalkan');
                    break;
            }
        }

        $pesanan = $query->orderByDesc('tgl_pesanan')
            ->orderByDesc('id_pesanan')
            ->paginate(10)
            ->withQueryString();

        $summary = Pesanan::query()
            ->selectRaw('COUNT(*) as total_pesanan')
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN status_bayar = 'Pending' THEN 1 ELSE 0 END), 0) as menunggu_pembayaran"
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN status_pengiriman = 'Diproses' AND (metode_bayar = 'cod' OR (status_bayar = 'Lunas' AND metode_bayar IN ('transfer_bank', 'bank_transfer', 'ewallet'))) THEN 1 ELSE 0 END), 0) as perlu_diproses"
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN status_pengiriman = 'Selesai' THEN 1 ELSE 0 END), 0) as selesai"
            )
            ->first();

        return view('admin.orders.index', compact(
            'pesanan',
            'summary'
        ));
    }

    /**
     * Menampilkan pesanan yang memenuhi syarat untuk pengelolaan pengiriman.
     */
    public function shippingIndex(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:Diproses,Dikirim'],
        ]);

        $eligibleOrders = $this->eligibleShippingOrders();

        $query = (clone $eligibleOrders)->with('user');

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $orderIdCandidate = preg_replace('/^#?SU-/i', '', $search);

            $query->where(function ($searchQuery) use ($search, $orderIdCandidate) {
                if (ctype_digit($orderIdCandidate)) {
                    $searchQuery->where(
                        'id_pesanan',
                        (int) $orderIdCandidate
                    )->orWhere(
                            'midtrans_order_id',
                            'like',
                            "%{$search}%"
                        );
                } else {
                    $searchQuery->where(
                        'midtrans_order_id',
                        'like',
                        "%{$search}%"
                    );
                }

                $searchQuery->orWhereHas(
                    'user',
                    function ($userQuery) use ($search) {
                        $userQuery->where('nama', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    }
                );
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status_pengiriman', $filters['status']);
        }

        $pesanan = $query->orderByDesc('tgl_pesanan')
            ->orderByDesc('id_pesanan')
            ->paginate(10)
            ->withQueryString();

        $summary = (clone $eligibleOrders)
            ->selectRaw('COUNT(*) as total_pengiriman')
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN status_pengiriman = 'Diproses' THEN 1 ELSE 0 END), 0) as perlu_diproses"
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN status_pengiriman = 'Dikirim' THEN 1 ELSE 0 END), 0) as sedang_dikirim"
            )
            ->first();

        return view('admin.shipping.index', compact(
            'pesanan',
            'summary'
        ));
    }

    /**
     * Menampilkan detail pengiriman pesanan yang masih aktif.
     */
    public function shippingShow($id)
    {
        $pesanan = $this->eligibleShippingOrders()
            ->with([
                'user',
                'detailPesanan.produk.merk',
            ])
            ->findOrFail($id);

        return view('admin.shipping.show', compact('pesanan'));
    }

    /**
     * Menampilkan detail satu pesanan.
     */
    public function show($id)
    {
        $pesanan = Pesanan::with([
            'user',
            'detailPesanan.produk.merk',
        ])->findOrFail($id);

        return view('admin.orders.show', compact('pesanan'));
    }

    /**
     * Mengonfirmasi uang COD yang sudah diterima oleh administrator.
     */
    public function confirmCodPayment($id)
    {
        $confirmed = DB::transaction(function () use ($id) {
            $pesanan = Pesanan::where('id_pesanan', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pesanan->metode_bayar !== 'cod') {
                throw ValidationException::withMessages([
                    'status_bayar' => 'Konfirmasi pembayaran ini hanya tersedia untuk pesanan COD.',
                ]);
            }

            if ($pesanan->status_pengiriman === 'Dibatalkan') {
                throw ValidationException::withMessages([
                    'status_bayar' => 'Pesanan yang dibatalkan tidak dapat dikonfirmasi pembayarannya.',
                ]);
            }

            if ($pesanan->status_bayar === 'Lunas') {
                return false;
            }

            if ($pesanan->status_bayar !== 'Pending') {
                throw ValidationException::withMessages([
                    'status_bayar' => 'Hanya pembayaran COD berstatus Pending yang dapat dikonfirmasi.',
                ]);
            }

            $updates = ['status_bayar' => 'Lunas'];

            if (!$pesanan->paid_at) {
                $updates['paid_at'] = now();
            }

            $pesanan->update($updates);

            return true;
        });

        return redirect()
            ->route('admin.orders.show', $id)
            ->with(
                'success',
                $confirmed
                ? 'Pembayaran COD berhasil dikonfirmasi.'
                : 'Pembayaran COD sudah berstatus Lunas.'
            );
    }

    /**
     * Memperbarui nomor resi dan status pengiriman.
     */
    public function updateShipping(Request $request, $id)
    {
        $validated = $request->validate([
            'kurir' => [
                'nullable',
                'string',
                'max:100',
            ],
            'resi' => [
                'nullable',
                'string',
                'max:50',
                'required_if:status_pengiriman,Dikirim,Selesai',
            ],
            'status_pengiriman' => [
                'required',
                'in:Diproses,Dikirim,Selesai',
            ],
        ], [
            'resi.required_if' => 'Nomor resi wajib diisi ketika pesanan dikirim atau selesai.',
            'resi.max' => 'Nomor resi maksimal 50 karakter.',
            'status_pengiriman.in' => 'Status pengiriman tidak valid.',
        ]);

        DB::transaction(function () use ($id, $validated) {
            $pesanan = Pesanan::where('id_pesanan', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pesanan->status_pengiriman === 'Dibatalkan') {
                throw ValidationException::withMessages([
                    'status_pengiriman' => 'Pesanan yang sudah dibatalkan tidak dapat diproses.',
                ]);
            }

            $paymentAllowsShipping = $pesanan->metode_bayar === 'cod'
                ? in_array($pesanan->status_bayar, ['Pending', 'Lunas'], true)
                : $pesanan->status_bayar === 'Lunas';

            if (!$paymentAllowsShipping) {
                throw ValidationException::withMessages([
                    'status_pengiriman' => $pesanan->metode_bayar === 'cod'
                        ? 'Status pembayaran COD tidak valid untuk diproses.'
                        : 'Pesanan hanya dapat dikirim setelah pembayaran lunas.',
                ]);
            }

            $statusLama = $pesanan->status_pengiriman;
            $statusBaru = $validated['status_pengiriman'];

            if (
                $statusBaru === 'Selesai' &&
                $pesanan->status_bayar !== 'Lunas'
            ) {
                throw ValidationException::withMessages([
                    'status_pengiriman' => 'Pesanan hanya dapat diselesaikan setelah pembayaran lunas.',
                ]);
            }

            $alurStatus = [
                'Diproses' => ['Diproses', 'Dikirim'],
                'Dikirim' => ['Dikirim', 'Selesai'],
                'Selesai' => ['Selesai'],
            ];

            if (!\in_array($statusBaru, $alurStatus[$statusLama] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status_pengiriman' => 'Perubahan status tidak valid. Pastikan pengiriman berjalan secara berurutan.',
                ]);
            }

            $pesanan->update([
                'kurir' => array_key_exists('kurir', $validated)
                    ? $validated['kurir']
                    : $pesanan->kurir,
                'resi' => $validated['resi'] ?? $pesanan->resi,
                'status_pengiriman' => $statusBaru,
            ]);
        });

        return redirect()
            ->route(
                $validated['status_pengiriman'] === 'Selesai'
                ? 'admin.orders.show'
                : ($request->routeIs('admin.shipping.update')
                    ? 'admin.shipping.show'
                    : 'admin.orders.show'),
                $id
            )
            ->with('success', 'Informasi pengiriman berhasil diperbarui.');
    }

    private function eligibleShippingOrders(): Builder
    {
        return Pesanan::query()
            ->whereIn('status_pengiriman', ['Diproses', 'Dikirim'])
            ->where(function ($paymentQuery) {
                $paymentQuery->where('metode_bayar', 'cod')
                    ->orWhere(function ($paidQuery) {
                        $paidQuery->whereIn('metode_bayar', [
                            'transfer_bank',
                            'bank_transfer',
                            'ewallet',
                        ])->where('status_bayar', 'Lunas');
                    });
            });
    }

}
