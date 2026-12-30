<?php

namespace App\Services;

use App\Models\ProdukSepatu;

class CartSnapshotService
{
    public function refresh(array $cart): array
    {
        $productIds = collect($cart)
            ->pluck('product_id')
            ->filter()
            ->unique()
            ->all();

        $products = ProdukSepatu::with('merk')
            ->whereIn('id_produk', $productIds)
            ->get()
            ->keyBy('id_produk');

        $total = 0;
        $totalItems = 0;

        foreach ($cart as $key => $item) {
            $product = $products->get($item['product_id'] ?? null);
            $quantity = (int) ($item['quantity'] ?? 0);

            if (! $product) {
                $cart[$key]['available'] = false;
                $cart[$key]['available_stock'] = 0;
                $cart[$key]['stock_warning'] = 'Produk sudah tidak tersedia.';
            } else {
                $cart[$key]['available'] = true;
                $cart[$key]['available_stock'] = $product->stok;
                $cart[$key]['name'] = $product->nama_sepatu;
                $cart[$key]['brand'] = $product->merk?->nama_merk
                    ?? 'Merek tidak tersedia';
                $cart[$key]['slug'] = $product->slug;
                $cart[$key]['image'] = $product->gambar;
                $cart[$key]['image_url'] = $product->gambar_url;
                $cart[$key]['price'] = $product->harga;

                if (! $this->isVariantAvailable(
                    $product,
                    (string) ($item['size'] ?? ''),
                    (string) ($item['color'] ?? '')
                )) {
                    $cart[$key]['stock_warning'] =
                        'Ukuran atau warna produk sudah berubah. Hapus produk ini lalu pilih variasi terbaru.';
                } elseif ($quantity > $product->stok) {
                    $cart[$key]['stock_warning'] =
                        'Jumlah melebihi stok terbaru. Stok tersedia: '.$product->stok;
                } else {
                    $cart[$key]['stock_warning'] = null;
                }
            }

            $cart[$key]['subtotal'] =
                (float) ($cart[$key]['price'] ?? 0) * $quantity;
            $total += $cart[$key]['subtotal'];
            $totalItems += $quantity;
        }

        return [
            'cart' => $cart,
            'total' => $total,
            'totalItems' => $totalItems,
        ];
    }

    public function isVariantAvailable(
        ProdukSepatu $product,
        string $size,
        string $color
    ): bool {
        $colors = array_map('trim', explode(',', $product->warna));
        $sizeParts = array_map('trim', explode('-', $product->ukuran));
        $sizeStart = (int) ($sizeParts[0] ?? 38);
        $sizeEnd = (int) ($sizeParts[count($sizeParts) - 1] ?? $sizeStart);
        $availableSizes = array_map(
            'strval',
            range($sizeStart, $sizeEnd)
        );

        return in_array($size, $availableSizes, true)
            && in_array($color, $colors, true);
    }
}
