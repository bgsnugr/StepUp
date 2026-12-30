<?php

namespace App\Http\Controllers;

use App\Models\Merk;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminBrandController extends Controller
{
    // Menampilkan daftar merek
    public function index()
    {
        $merks = Merk::withCount('produk')
            ->orderBy('nama_merk')
            ->get();

        return view('admin.brands.index', compact('merks'));
    }

    // Menampilkan form tambah merek
    public function create()
    {
        return view('admin.brands.create');
    }

    // Menyimpan merek baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_merk' => [
                'required',
                'string',
                'max:100',
                'unique:merk,nama_merk',
            ],
        ], [
            'nama_merk.required' => 'Nama merek wajib diisi.',
            'nama_merk.unique' => 'Merek tersebut sudah terdaftar.',
            'nama_merk.max' => 'Nama merek maksimal 100 karakter.',
        ]);

        Merk::create($validated);

        return redirect()
            ->route('admin.brands.index')
            ->with('success', 'Merek berhasil ditambahkan.');
    }

    // Menampilkan form edit merek
    public function edit($id)
    {
        $merk = Merk::findOrFail($id);

        return view('admin.brands.edit', compact('merk'));
    }

    // Memperbarui merek
    public function update(Request $request, $id)
    {
        $merk = Merk::findOrFail($id);

        $validated = $request->validate([
            'nama_merk' => [
                'required',
                'string',
                'max:100',
                Rule::unique('merk', 'nama_merk')
                    ->ignore($merk->id_merk, 'id_merk'),
            ],
        ], [
            'nama_merk.required' => 'Nama merek wajib diisi.',
            'nama_merk.unique' => 'Nama merek sudah digunakan.',
            'nama_merk.max' => 'Nama merek maksimal 100 karakter.',
        ]);

        $merk->update($validated);

        return redirect()
            ->route('admin.brands.index')
            ->with('success', 'Merek berhasil diperbarui.');
    }

    // Menghapus merek
    public function destroy($id)
    {
        $merk = Merk::findOrFail($id);

        // Merek tidak boleh dihapus jika masih digunakan produk
        if ($merk->produk()->exists()) {
            return redirect()
                ->route('admin.brands.index')
                ->with('error', 'Merek tidak dapat dihapus karena masih digunakan oleh produk.');
        }

        $merk->delete();

        return redirect()
            ->route('admin.brands.index')
            ->with('success', 'Merek berhasil dihapus.');
    }
}
