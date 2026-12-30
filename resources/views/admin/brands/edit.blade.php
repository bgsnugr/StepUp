
@extends('admin.layouts.app')

@section('title', 'Edit Merek | StepUp')
@section('page-heading', 'Edit Merek')

@section('content')
<div class="container-fluid">

    {{-- Judul halaman --}}
    <div class="mb-4">
        <h4>Edit Merek</h4>
        <p class="text-muted">
            Perbarui informasi merek sepatu yang tersedia di StepUp.
        </p>
    </div>

    {{-- Notifikasi error umum --}}
    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Periksa kembali data yang dimasukkan.</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form edit merek --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <form
                action="{{ route('admin.brands.update', $merk->id_merk) }}"
                method="POST"
            >
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="nama_merk" class="form-label">
                        Nama Merek <span class="text-danger">*</span>
                    </label>

                    <input
                        type="text"
                        name="nama_merk"
                        id="nama_merk"
                        class="form-control @error('nama_merk') is-invalid @enderror"
                        value="{{ old('nama_merk', $merk->nama_merk) }}"
                        placeholder="Contoh: Converse"
                        maxlength="100"
                        required
                    >

                    @error('nama_merk')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                    <small class="text-muted">
                        Masukkan nama merek maksimal 100 karakter.
                    </small>
                </div>

                <hr>

                <div class="d-flex justify-content-end align-items-center">
                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-save"></i>
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>
    </div>

</div>
@endsection
