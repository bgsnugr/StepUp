<?php

namespace App\Http\Controllers;

use App\Models\ProdukSepatu;
use App\Models\Merk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminStockController extends Controller
{
    // Menampilkan daftar stok produk
    public function index(Request $request)
    {
        $query = ProdukSepatu::with('merk');

        // Pencarian nama produk
        if ($request->filled('search')) {
            $query->where(
                'nama_sepatu',
                'like',
                '%' . $request->search . '%'
            );
        }

        // Filter berdasarkan merek
        if ($request->filled('brand')) {
            $query->where('id_merk', $request->brand);
        }

        // Filter berdasarkan kondisi stok
        if ($request->status === 'habis') {
            $query->where('stok', 0);
        } elseif ($request->status === 'menipis') {
            $query->whereBetween('stok', [1, 5]);
        } elseif ($request->status === 'tersedia') {
            $query->where('stok', '>', 5);
        }

        $products = $query
            ->orderBy('stok', 'asc')
            ->orderBy('nama_sepatu', 'asc')
            ->paginate(10)
            ->withQueryString();

        $merks = Merk::orderBy('nama_merk')->get();

        return view('admin.stocks.index', compact(
            'products',
            'merks'
        ));
    }

    // Memperbarui stok produk
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'stok' => [
                'required',
                'integer',
                'min:0',
                'max:999999',
            ],
        ], [
            'stok.required' => 'Jumlah stok wajib diisi.',
            'stok.integer' => 'Stok harus berupa bilangan bulat.',
            'stok.min' => 'Stok tidak boleh kurang dari 0.',
            'stok.max' => 'Jumlah stok terlalu besar.',
        ]);

        DB::transaction(function () use ($id, $validated) {
            $product = ProdukSepatu::where(
                'id_produk',
                $id
            )->lockForUpdate()->firstOrFail();

            $product->update([
                'stok' => $validated['stok'],
            ]);
        });

        return redirect()
            ->route('admin.stocks.index')
            ->with('success', 'Stok produk berhasil diperbarui.');
    }
}
