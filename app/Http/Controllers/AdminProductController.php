<?php

namespace App\Http\Controllers;

use App\Models\ProdukSepatu;
use App\Models\Merk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AdminProductController extends Controller
{
    // Menampilkan seluruh produk
    public function index(Request $request)
    {
        $validator = Validator::make($request->query(), [
            'search' => ['nullable', 'string', 'max:100'],
            'brand' => ['nullable', 'integer', 'exists:merk,id_merk'],
            'status' => ['nullable', 'in:available,low,out'],
            'sort' => ['nullable', 'in:latest,oldest,price_asc,price_desc'],
        ], [
            'search.max' => 'Pencarian maksimal 100 karakter.',
            'brand.exists' => 'Merek yang dipilih tidak tersedia.',
            'status.in' => 'Filter status stok tidak valid.',
            'sort.in' => 'Urutan produk tidak valid.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('admin.products.index')
                ->withErrors($validator)
                ->withInput($request->query());
        }

        $filters = $validator->validated();
        $sort = $filters['sort'] ?? 'latest';

        $summary = ProdukSepatu::query()
            ->selectRaw('COUNT(*) as total_produk')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN stok > 0 THEN 1 ELSE 0 END), 0) as produk_tersedia'
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN stok BETWEEN 1 AND 5 THEN 1 ELSE 0 END), 0) as stok_menipis'
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN stok = 0 THEN 1 ELSE 0 END), 0) as stok_habis'
            )
            ->first();

        $query = ProdukSepatu::with('merk');

        if (!empty($filters['search'])) {
            $query->where(
                'nama_sepatu',
                'like',
                '%' . $filters['search'] . '%'
            );
        }

        if (!empty($filters['brand'])) {
            $query->where('id_merk', $filters['brand']);
        }

        if (($filters['status'] ?? null) === 'available') {
            $query->where('stok', '>', 5);
        } elseif (($filters['status'] ?? null) === 'low') {
            $query->whereBetween('stok', [1, 5]);
        } elseif (($filters['status'] ?? null) === 'out') {
            $query->where('stok', 0);
        }

        switch ($sort) {
            case 'oldest':
                $query->orderBy('id_produk');
                break;

            case 'price_asc':
                $query->orderBy('harga')->orderByDesc('id_produk');
                break;

            case 'price_desc':
                $query->orderByDesc('harga')->orderByDesc('id_produk');
                break;

            default:
                $query->orderByDesc('id_produk');
                break;
        }

        $products = $query->paginate(10)->withQueryString();

        $merks = Merk::orderBy('nama_merk')->get();

        return view('admin.products.index', compact(
            'products',
            'merks',
            'summary',
            'sort'
        ));
    }

    // Form tambah produk
    public function create()
    {
        $merks = Merk::orderBy('nama_merk')->get();

        return view('admin.products.create', compact('merks'));
    }

    // Simpan produk baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_merk' => ['required', 'exists:merk,id_merk'],
            'nama_sepatu' => ['required', 'string', 'max:150'],
            'ukuran' => ['required', 'string', 'max:10'],
            'warna' => ['required', 'string', 'max:50'],
            'harga' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'stok' => ['required', 'integer', 'min:0', 'max:999999'],
            'deskripsi' => ['nullable', 'string'],
            'gambar' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096'
            ],
        ]);

        // Menggunakan disk sesuai konfigurasi
        $disk = config('filesystems.uploads_disk');
        $directory = $this->productUploadDirectory($disk);

        $gambar = $request->file('gambar')
            ->store($directory, $disk);

        if (!$gambar) {
            return back()->withInput()
                ->with('error', 'Gagal mengunggah gambar produk.');
        }

        $slug = $this->generateSlug($validated['nama_sepatu']);

        ProdukSepatu::create([
            'id_merk' => $validated['id_merk'],
            'id_admin' => Auth::guard('admin')->id(),
            'nama_sepatu' => $validated['nama_sepatu'],
            'ukuran' => $validated['ukuran'],
            'warna' => $validated['warna'],
            'harga' => $validated['harga'],
            'stok' => $validated['stok'],
            'slug' => $slug,
            'deskripsi' => $validated['deskripsi'] ?? null,
            'gambar' => $gambar,
        ]);

        return redirect()->route('admin.products.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    // Form edit produk
    public function edit($id)
    {
        $product = ProdukSepatu::findOrFail($id);
        $merks = Merk::orderBy('nama_merk')->get();

        return view('admin.products.edit', compact(
            'product',
            'merks'
        ));
    }

    // Update produk
    public function update(Request $request, $id)
    {
        $product = ProdukSepatu::findOrFail($id);

        $validated = $request->validate([
            'id_merk' => ['required', 'exists:merk,id_merk'],
            'nama_sepatu' => ['required', 'string', 'max:150'],
            'ukuran' => ['required', 'string', 'max:10'],
            'warna' => ['required', 'string', 'max:50'],
            'harga' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'stok' => ['required', 'integer', 'min:0', 'max:999999'],
            'deskripsi' => ['nullable', 'string'],
            'gambar' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096'
            ],
        ]);

        $slug = $this->generateSlug(
            $validated['nama_sepatu'],
            $product->id_produk
        );

        $disk = config('filesystems.uploads_disk');
        $directory = $this->productUploadDirectory($disk);

        $gambarLama = $product->gambar;
        $gambarBaru = $gambarLama;

        if ($request->hasFile('gambar')) {
            $gambarBaru = $request->file('gambar')
                ->store($directory, $disk);

            if (!$gambarBaru) {
                return back()->withInput()
                    ->with('error', 'Gagal mengunggah gambar produk.');
            }
        }

        $product->update([
            'id_merk' => $validated['id_merk'],
            'nama_sepatu' => $validated['nama_sepatu'],
            'ukuran' => $validated['ukuran'],
            'warna' => $validated['warna'],
            'harga' => $validated['harga'],
            'stok' => $validated['stok'],
            'slug' => $slug,
            'deskripsi' => $validated['deskripsi'] ?? null,
            'gambar' => $gambarBaru,
        ]);

        // Hapus gambar lama jika gambar berhasil diganti
        if (
            $request->hasFile('gambar') &&
            $gambarLama &&
            $gambarLama !== $gambarBaru
        ) {
            Storage::disk($disk)->delete(
                $this->normalizeProductPathForDisk(
                    $gambarLama,
                    $disk
                )
            );
        }

        return redirect()->route('admin.products.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    // Hapus produk
    public function destroy($id)
    {
        $product = ProdukSepatu::findOrFail($id);

        if ($product->detailPesanan()->exists()) {
            return back()->with(
                'error',
                'Produk tidak dapat dihapus karena sudah tercatat dalam pesanan.'
            );
        }

        $disk = config('filesystems.uploads_disk');

        if ($product->gambar) {
            Storage::disk($disk)->delete(
                $this->normalizeProductPathForDisk(
                    $product->gambar,
                    $disk
                )
            );
        }

        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('success', 'Produk berhasil dihapus.');
    }

    // Menentukan folder upload produk sesuai disk
    private function productUploadDirectory(string $disk): string
    {
        $driver = config(
            'filesystems.disks.'.$disk.'.driver',
            'local'
        );

        return $driver === 's3'
            ? 'storage/app/public/products'
            : 'products';
    }

    private function normalizeProductPathForDisk(
        string $path,
        string $disk
    ): string {
        $driver = config(
            'filesystems.disks.'.$disk.'.driver',
            'local'
        );
        $prefix = 'storage/app/public/';
        $path = ltrim($path, '/');

        if ($driver === 's3') {
            return str_starts_with($path, $prefix)
                ? $path
                : $prefix.$path;
        }

        return str_starts_with($path, $prefix)
            ? substr($path, strlen($prefix))
            : $path;
    }

    // Membuat slug unik
    private function generateSlug($nama, $ignoreId = null)
    {
        $baseSlug = Str::slug($nama);
        $slug = $baseSlug;
        $counter = 1;

        while (
            ProdukSepatu::where('slug', $slug)
                ->when($ignoreId, function ($query) use ($ignoreId) {
                    $query->where('id_produk', '!=', $ignoreId);
                })
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
