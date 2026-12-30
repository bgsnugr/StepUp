
@extends('admin.layouts.app')

@section('title', 'Tambah Merek - StepUp')
@section('page-heading', 'Manajemen Merek')

@section('content')
<div class="container-fluid px-0">

    {{-- Header halaman --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Tambah Merek</h4>
            <p class="text-muted mb-0">
                Tambahkan merek sepatu baru ke katalog StepUp.
            </p>
        </div>
    </div>

    {{-- Notifikasi error --}}
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Periksa kembali data yang dimasukkan.</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Form tambah merek --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <form action="{{ route('admin.brands.store') }}" method="POST">
                @csrf

                <div class="mb-4">
                    <label for="nama_merk" class="form-label fw-semibold">
                        Nama Merek <span class="text-danger">*</span>
                    </label>

                    <input
                        type="text"
                        name="nama_merk"
                        id="nama_merk"
                        class="form-control @error('nama_merk') is-invalid @enderror"
                        value="{{ old('nama_merk') }}"
                        placeholder="Contoh: Converse"
                        maxlength="100"
                        required
                        autofocus
                    >

                    @error('nama_merk')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                    <small class="text-muted">
                        Masukkan nama merek sepatu yang ingin ditambahkan.
                    </small>
                </div>

                <hr>

                <div class="d-flex justify-content-end gap-2">
                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-check-lg"></i>
                        Simpan Merek
                    </button>
                </div>

            </form>

        </div>
    </div>

</div>
@endsection
