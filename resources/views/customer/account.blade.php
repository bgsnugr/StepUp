
@extends('layouts.customer')

@section('title', 'Akun Saya - StepUp')

@push('styles')
<style>
    .account-section {
        padding: 45px 0 70px;
        min-height: 600px;
        background: #fafafa;
    }

    .account-sidebar,
    .account-content {
        background: #fff;
        border: 1px solid #e9e9e9;
        border-radius: 8px;
    }

    .account-sidebar { padding: 22px; }
    .account-content { padding: 30px; }

    .account-user {
        display: flex;
        align-items: center;
        gap: 13px;
        padding-bottom: 22px;
        border-bottom: 1px solid #eee;
        margin-bottom: 18px;
    }

    .account-avatar {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: #f0f0f0;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        font-size: 22px;
        flex-shrink: 0;
    }

    .account-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .account-menu {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 10px;
        color: #555;
        text-decoration: none;
        border-radius: 5px;
        font-size: 14px;
        cursor: pointer;
        width: 100%;
        border: none;
        background: transparent;
        text-align: left;
    }

    .account-menu:hover,
    .account-menu.active {
        background: #f4f4f4;
        color: #171717;
        font-weight: 600;
    }

    .account-heading {
        font-size: 21px;
        font-weight: 700;
        margin-bottom: 6px;
    }

    .account-description {
        color: #888;
        font-size: 13px;
        margin-bottom: 28px;
    }

    .form-label {
        font-size: 13px;
        font-weight: 600;
    }

    .form-control,
    .form-select {
        border-radius: 5px;
        padding: 10px 12px;
        font-size: 14px;
    }

    .btn-stepup {
        background: #171717;
        color: white;
        padding: 10px 25px;
        border-radius: 4px;
        font-size: 13px;
    }

    .btn-stepup:hover {
        background: #333;
        color: white;
    }

    .profile-photo {
        width: 90px;
        height: 90px;
        border-radius: 50%;
        object-fit: cover;
        background: #eee;
    }

    .address-card {
        border: 1px solid #e5e5e5;
        border-radius: 6px;
        padding: 20px;
        margin-bottom: 16px;
    }

    .address-badge { font-size: 11px; }

    @media (max-width: 767px) {
        .account-content { padding: 20px; }
    }
</style>
@endpush

@section('content')
<section class="account-section">
    <div class="container">

        <div class="mb-4">
            <h4 class="fw-bold mb-1">Akun Saya</h4>
            <p class="text-secondary small mb-0">
                Kelola informasi pribadi dan pengaturan akun StepUp.
            </p>
        </div>

        <div class="row g-4">

            <!-- SIDEBAR -->
            <div class="col-lg-3">
                <div class="account-sidebar">

                    <div class="account-user">
                        <div class="account-avatar">
                            @if($user->foto_profil)
                                <img src="{{ Storage::disk(config('filesystems.uploads_disk'))->url($user->foto_profil) }}" alt="Foto profil">
                            @else
                                <i class="bi bi-person"></i>
                            @endif
                        </div>

                        <div class="overflow-hidden">
                            <div class="fw-bold text-truncate">{{ $user->nama }}</div>
                            <div class="small text-secondary text-truncate">{{ $user->email }}</div>
                        </div>
                    </div>

                    <div class="small fw-bold text-secondary mb-2">
                        PENGATURAN AKUN
                    </div>

                    <button type="button" class="account-menu active"
                        onclick="showAccountTab('profile', this)">
                        <i class="bi bi-person"></i> Profil Saya
                    </button>

                    <button type="button" class="account-menu"
                        onclick="showAccountTab('address', this)">
                        <i class="bi bi-geo-alt"></i> Alamat Saya
                    </button>

                    <button type="button" class="account-menu"
                        onclick="showAccountTab('password', this)">
                        <i class="bi bi-shield-lock"></i> Ubah Password
                    </button>

                </div>
            </div>

            <!-- KONTEN -->
            <div class="col-lg-9">
                <div class="account-content">

                    @if(session('success'))
                        <div class="alert alert-success small">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger small">
                            <strong>Periksa kembali data yang dimasukkan:</strong>
                            <ul class="mb-0 mt-2">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- ================================= -->
                    <!-- TAB PROFIL -->
                    <!-- ================================= -->

                    <div id="profile-tab" class="account-tab">

                        <h5 class="account-heading">Profil Saya</h5>
                        <p class="account-description">
                            Kelola informasi profil untuk mengontrol,
                            melindungi, dan mengamankan akun.
                        </p>

                        <form action="{{ route('account.profile.update') }}"
                            method="POST" enctype="multipart/form-data">

                            @csrf
                            @method('PUT')

                            <div class="row g-4">

                                <div class="col-12 text-center mb-2">

                                    @if($user->foto_profil)
                                        <img src="{{ Storage::disk(config('filesystems.uploads_disk'))->url($user->foto_profil) }}"
                                            class="profile-photo" alt="Foto profil">
                                    @else
                                        <div class="profile-photo d-inline-flex align-items-center justify-content-center">
                                            <i class="bi bi-person fs-1 text-secondary"></i>
                                        </div>
                                    @endif

                                    <div class="mt-3">
                                        <label class="form-label">Ganti Foto Profil</label>
                                        <input type="file" name="foto_profil"
                                            class="form-control"
                                            accept="image/jpeg,image/png,image/webp">

                                        <small class="text-secondary">
                                            Format JPG, PNG, atau WEBP. Maksimal 2 MB.
                                        </small>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Nama Lengkap</label>
                                    <input type="text" name="nama"
                                        class="form-control @error('nama') is-invalid @enderror"
                                        value="{{ old('nama', $user->nama) }}" required>
                                    @error('nama')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email"
                                        class="form-control @error('email') is-invalid @enderror"
                                        value="{{ old('email', $user->email) }}" required>
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Nomor HP</label>
                                    <input type="text" name="no_hp" maxlength="15"
                                        class="form-control @error('no_hp') is-invalid @enderror"
                                        value="{{ old('no_hp', $user->no_hp) }}">
                                    @error('no_hp')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Jenis Kelamin</label>
                                    <select name="jenis_kelamin" class="form-select">
                                        <option value="">Pilih jenis kelamin</option>
                                        <option value="Laki-laki"
                                            {{ old('jenis_kelamin', $user->jenis_kelamin) == 'Laki-laki' ? 'selected' : '' }}>
                                            Laki-laki
                                        </option>
                                        <option value="Perempuan"
                                            {{ old('jenis_kelamin', $user->jenis_kelamin) == 'Perempuan' ? 'selected' : '' }}>
                                            Perempuan
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Tanggal Lahir</label>
                                    <input type="date" name="tanggal_lahir" class="form-control"
                                        value="{{ old('tanggal_lahir', $user->tanggal_lahir?->format('Y-m-d')) }}">
                                </div>

                                <div class="col-12">
                                    <button type="submit" class="btn btn-stepup">
                                        Simpan Perubahan
                                    </button>
                                </div>

                            </div>
                        </form>
                    </div>

                    <!-- ================================= -->
                    <!-- TAB ALAMAT -->
                    <!-- ================================= -->

                    <div id="address-tab" class="account-tab d-none">

                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
                            <div>
                                <h5 class="account-heading">Alamat Saya</h5>
                                <p class="account-description mb-0">
                                    Kelola alamat pengiriman untuk pesananmu.
                                </p>
                            </div>

                            <button class="btn btn-stepup" type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#formTambahAlamat">
                                <i class="bi bi-plus-lg me-1"></i> Tambah Alamat
                            </button>
                        </div>

                        <!-- FORM TAMBAH ALAMAT -->
                        <div class="collapse mb-4" id="formTambahAlamat">
                            <div class="border rounded p-4">

                                <h6 class="fw-bold mb-3">Tambah Alamat Baru</h6>

                                <form action="{{ route('account.address.store') }}"
                                    method="POST" class="address-form-wilayah">

                                    @csrf

                                    <div class="row g-3">

                                        <div class="col-md-6">
                                            <label class="form-label">Nama Penerima</label>
                                            <input type="text" name="nama_penerima"
                                                class="form-control" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label">Nomor HP</label>
                                            <input type="text" name="no_hp"
                                                class="form-control" maxlength="15" required>
                                        </div>

                                        <div class="col-12">
                                            <label class="form-label">Alamat Lengkap</label>
                                            <textarea name="alamat_lengkap" class="form-control"
                                                rows="3" required></textarea>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label">Provinsi</label>
                                            <select name="provinsi"
                                                class="form-select select-provinsi" required>
                                                <option value="">Memuat provinsi...</option>
                                            </select>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label">Kabupaten/Kota</label>
                                            <select name="kota"
                                                class="form-select select-kota" disabled required>
                                                <option value="">Pilih provinsi terlebih dahulu</option>
                                            </select>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label">Kecamatan</label>
                                            <select name="kecamatan"
                                                class="form-select select-kecamatan" disabled required>
                                                <option value="">Pilih kabupaten/kota terlebih dahulu</option>
                                            </select>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label">Desa/Kelurahan</label>
                                            <select name="desa"
                                                class="form-select select-desa" disabled required>
                                                <option value="">Pilih kecamatan terlebih dahulu</option>
                                            </select>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label">Kode Pos</label>
                                            <input type="text" name="kode_pos"
                                                class="form-control" maxlength="10"
                                                placeholder="Masukkan kode pos" required>
                                            <small class="text-secondary">
                                                Isi sesuai kode pos wilayah.
                                            </small>
                                        </div>

                                        <div class="col-12">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox"
                                                    name="is_utama" value="1" id="alamatUtamaBaru">
                                                <label class="form-check-label small"
                                                    for="alamatUtamaBaru">
                                                    Jadikan alamat utama
                                                </label>
                                            </div>
                                        </div>

                                        <div class="col-12">
                                            <button type="submit" class="btn btn-stepup">
                                                Simpan Alamat
                                            </button>
                                        </div>

                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- DAFTAR ALAMAT -->
                        @forelse($alamatPengiriman as $alamat)

                            <div class="address-card">

                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">

                                    <div>
                                        <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
                                            <strong>{{ $alamat->nama_penerima }}</strong>

                                            @if($alamat->is_utama)
                                                <span class="badge bg-dark address-badge">
                                                    Alamat Utama
                                                </span>
                                            @endif
                                        </div>

                                        <div class="small text-secondary mb-2">
                                            <i class="bi bi-telephone me-2"></i>
                                            {{ $alamat->no_hp }}
                                        </div>

                                        <div class="small text-secondary">
                                            {{ $alamat->alamat_lengkap }}<br>
                                            {{ $alamat->desa ? $alamat->desa . ', ' : '' }}
                                            {{ $alamat->kecamatan ? $alamat->kecamatan . ', ' : '' }}
                                            {{ $alamat->kota }},
                                            {{ $alamat->provinsi }}
                                            {{ $alamat->kode_pos }}
                                        </div>
                                    </div>

                                    <div class="d-flex gap-2 flex-wrap">

                                        <button type="button" class="btn btn-sm btn-outline-dark"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#editAlamat{{ $alamat->id_alamat }}">
                                            <i class="bi bi-pencil me-1"></i> Edit
                                        </button>

                                        <form action="{{ route('account.address.delete', $alamat->id_alamat) }}"
                                            method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus alamat ini?')">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash me-1"></i> Hapus
                                            </button>
                                        </form>

                                    </div>
                                </div>

                                <!-- FORM EDIT ALAMAT -->
                                <div class="collapse mt-3" id="editAlamat{{ $alamat->id_alamat }}">

                                    <form action="{{ route('account.address.update', $alamat->id_alamat) }}"
                                        method="POST" class="address-form-wilayah">

                                        @csrf
                                        @method('PUT')

                                        <div class="row g-3">

                                            <div class="col-md-6">
                                                <label class="form-label">Nama Penerima</label>
                                                <input type="text" name="nama_penerima"
                                                    class="form-control"
                                                    value="{{ $alamat->nama_penerima }}" required>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label">Nomor HP</label>
                                                <input type="text" name="no_hp"
                                                    class="form-control" maxlength="15"
                                                    value="{{ $alamat->no_hp }}" required>
                                            </div>

                                            <div class="col-12">
                                                <label class="form-label">Alamat Lengkap</label>
                                                <textarea name="alamat_lengkap" class="form-control"
                                                    rows="3" required>{{ $alamat->alamat_lengkap }}</textarea>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label">Provinsi</label>
                                                <select name="provinsi"
                                                    class="form-select select-provinsi"
                                                    data-current="{{ $alamat->provinsi }}" required>
                                                    <option value="">Memuat provinsi...</option>
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label">Kabupaten/Kota</label>
                                                <select name="kota"
                                                    class="form-select select-kota"
                                                    data-current="{{ $alamat->kota }}"
                                                    disabled required>
                                                    <option value="">Memuat kabupaten/kota...</option>
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label">Kecamatan</label>
                                                <select name="kecamatan"
                                                    class="form-select select-kecamatan"
                                                    data-current="{{ $alamat->kecamatan }}"
                                                    disabled required>
                                                    <option value="">Memuat kecamatan...</option>
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label">Desa/Kelurahan</label>
                                                <select name="desa"
                                                    class="form-select select-desa"
                                                    data-current="{{ $alamat->desa }}"
                                                    disabled required>
                                                    <option value="">Memuat desa/kelurahan...</option>
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label">Kode Pos</label>
                                                <input type="text" name="kode_pos"
                                                    class="form-control"
                                                    value="{{ $alamat->kode_pos }}"
                                                    maxlength="10" required>
                                            </div>

                                            <div class="col-12">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox"
                                                        name="is_utama" value="1"
                                                        id="alamatUtama{{ $alamat->id_alamat }}"
                                                        {{ $alamat->is_utama ? 'checked' : '' }}>

                                                    <label class="form-check-label small"
                                                        for="alamatUtama{{ $alamat->id_alamat }}">
                                                        Jadikan alamat utama
                                                    </label>
                                                </div>
                                            </div>

                                            <div class="col-12">
                                                <button type="submit" class="btn btn-stepup">
                                                    Simpan Perubahan
                                                </button>
                                            </div>

                                        </div>
                                    </form>
                                </div>

                            </div>

                        @empty

                            <div class="text-center border rounded p-5">
                                <i class="bi bi-geo-alt fs-1 text-secondary"></i>
                                <h6 class="fw-bold mt-3">Belum Ada Alamat</h6>
                                <p class="small text-secondary mb-0">
                                    Tambahkan alamat pengiriman untuk mempermudah proses checkout.
                                </p>
                            </div>

                        @endforelse

                    </div>

                    <!-- ================================= -->
                    <!-- TAB PASSWORD -->
                    <!-- ================================= -->

                    <div id="password-tab" class="account-tab d-none">

                        <h5 class="account-heading">Ubah Password</h5>
                        <p class="account-description">
                            Gunakan password yang kuat untuk menjaga keamanan akun.
                        </p>

                        <form action="{{ route('account.password.update') }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label class="form-label">Password Lama</label>
                                <input type="password" name="password_lama"
                                    class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Password Baru</label>
                                <input type="password" name="password_baru"
                                    class="form-control" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Konfirmasi Password Baru</label>
                                <input type="password"
                                    name="password_baru_confirmation"
                                    class="form-control" required>
                            </div>

                            <button type="submit" class="btn btn-stepup">
                                Ubah Password
                            </button>
                        </form>
                    </div>

                </div>
            </div>

        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    // ==========================================
    // NAVIGASI TAB AKUN
    // ==========================================

    function showAccountTab(tab, button) {
        document.querySelectorAll('.account-tab').forEach(function(element) {
            element.classList.add('d-none');
        });

        document.getElementById(tab + '-tab').classList.remove('d-none');

        document.querySelectorAll('.account-menu').forEach(function(element) {
            element.classList.remove('active');
        });

        button.classList.add('active');
    }


    // ==========================================
    // API WILAYAH LOKAL STEPUP
    // ==========================================

    const wilayahAPI = '/wilayah';


    async function ambilWilayah(url) {
        const response = await fetch(url, {
            headers: {
                'Accept': 'application/json'
            }
        });

        if (!response.ok) {
            throw new Error('Gagal mengambil data wilayah. Status: ' + response.status);
        }

        const result = await response.json();
        return result.data || [];
    }


    function isiDropdown(select, data, placeholder, selectedValue = '') {
        select.innerHTML = '';

        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = placeholder;
        select.appendChild(defaultOption);

        data.forEach(function(item) {
            const option = document.createElement('option');

            option.value = item.name;
            option.textContent = item.name;
            option.dataset.code = item.code;

            if (
                selectedValue &&
                item.name.toLowerCase() === selectedValue.toLowerCase()
            ) {
                option.selected = true;
            }

            select.appendChild(option);
        });

        select.disabled = false;
    }


    function kosongkanDropdown(select, placeholder) {
        select.innerHTML = '';

        const option = document.createElement('option');
        option.value = '';
        option.textContent = placeholder;

        select.appendChild(option);
        select.disabled = true;
    }


    // ==========================================
    // MEMUAT DATA AWAL DAN DATA ALAMAT TERSIMPAN
    // ==========================================

    async function prosesFormWilayah(form) {

        const provinsi = form.querySelector('.select-provinsi');
        const kota = form.querySelector('.select-kota');
        const kecamatan = form.querySelector('.select-kecamatan');
        const desa = form.querySelector('.select-desa');

        if (!provinsi || !kota || !kecamatan || !desa) return;

        const provinsiTersimpan = provinsi.dataset.current || '';
        const kotaTersimpan = kota.dataset.current || '';
        const kecamatanTersimpan = kecamatan.dataset.current || '';
        const desaTersimpan = desa.dataset.current || '';

        form.dataset.wilayahError = 'false';

        try {
            // PROVINSI
            provinsi.disabled = true;
            provinsi.innerHTML = '<option value="">Memuat provinsi...</option>';

            const dataProvinsi = await ambilWilayah(
                `${wilayahAPI}/provinsi`
            );

            isiDropdown(
                provinsi,
                dataProvinsi,
                'Pilih Provinsi',
                provinsiTersimpan
            );

            // KABUPATEN/KOTA
            if (provinsiTersimpan) {
                const selectedProvinsi = provinsi.selectedOptions[0];

                if (selectedProvinsi && selectedProvinsi.dataset.code) {
                    const dataKota = await ambilWilayah(
                        `${wilayahAPI}/kabupaten/${selectedProvinsi.dataset.code}`
                    );

                    isiDropdown(
                        kota,
                        dataKota,
                        'Pilih Kabupaten/Kota',
                        kotaTersimpan
                    );
                } else {
                    kosongkanDropdown(kota, 'Pilih provinsi terlebih dahulu');
                }
            } else {
                kosongkanDropdown(kota, 'Pilih provinsi terlebih dahulu');
            }

            // KECAMATAN
            if (kotaTersimpan && !kota.disabled) {
                const selectedKota = kota.selectedOptions[0];

                if (selectedKota && selectedKota.dataset.code) {
                    const dataKecamatan = await ambilWilayah(
                        `${wilayahAPI}/kecamatan/${selectedKota.dataset.code}`
                    );

                    isiDropdown(
                        kecamatan,
                        dataKecamatan,
                        'Pilih Kecamatan',
                        kecamatanTersimpan
                    );
                } else {
                    kosongkanDropdown(kecamatan, 'Pilih kabupaten/kota terlebih dahulu');
                }
            } else {
                kosongkanDropdown(kecamatan, 'Pilih kabupaten/kota terlebih dahulu');
            }

            // DESA/KELURAHAN
            if (kecamatanTersimpan && !kecamatan.disabled) {
                const selectedKecamatan = kecamatan.selectedOptions[0];

                if (selectedKecamatan && selectedKecamatan.dataset.code) {
                    const dataDesa = await ambilWilayah(
                        `${wilayahAPI}/desa/${selectedKecamatan.dataset.code}`
                    );

                    isiDropdown(
                        desa,
                        dataDesa,
                        'Pilih Desa/Kelurahan',
                        desaTersimpan
                    );
                } else {
                    kosongkanDropdown(desa, 'Pilih kecamatan terlebih dahulu');
                }
            } else {
                kosongkanDropdown(desa, 'Pilih kecamatan terlebih dahulu');
            }

        } catch (error) {
            console.error('Kesalahan API wilayah:', error);

            form.dataset.wilayahError = 'true';

            kosongkanDropdown(provinsi, 'Gagal memuat provinsi');
            kosongkanDropdown(kota, 'Gagal memuat kabupaten/kota');
            kosongkanDropdown(kecamatan, 'Gagal memuat kecamatan');
            kosongkanDropdown(desa, 'Gagal memuat desa/kelurahan');
        }


        // ==========================================
        // EVENT PROVINSI
        // ==========================================

        provinsi.addEventListener('change', async function() {

            kosongkanDropdown(kota, 'Memuat kabupaten/kota...');
            kosongkanDropdown(kecamatan, 'Pilih kabupaten/kota terlebih dahulu');
            kosongkanDropdown(desa, 'Pilih kecamatan terlebih dahulu');

            if (!this.value) {
                kosongkanDropdown(kota, 'Pilih provinsi terlebih dahulu');
                return;
            }

            try {
                const code = this.selectedOptions[0].dataset.code;

                const data = await ambilWilayah(
                    `${wilayahAPI}/kabupaten/${code}`
                );

                isiDropdown(kota, data, 'Pilih Kabupaten/Kota');

            } catch (error) {
                console.error(error);
                kosongkanDropdown(kota, 'Gagal memuat kabupaten/kota');
            }
        });


        // ==========================================
        // EVENT KABUPATEN/KOTA
        // ==========================================

        kota.addEventListener('change', async function() {

            kosongkanDropdown(kecamatan, 'Memuat kecamatan...');
            kosongkanDropdown(desa, 'Pilih kecamatan terlebih dahulu');

            if (!this.value) {
                kosongkanDropdown(kecamatan, 'Pilih kabupaten/kota terlebih dahulu');
                return;
            }

            try {
                const code = this.selectedOptions[0].dataset.code;

                const data = await ambilWilayah(
                    `${wilayahAPI}/kecamatan/${code}`
                );

                isiDropdown(kecamatan, data, 'Pilih Kecamatan');

            } catch (error) {
                console.error(error);
                kosongkanDropdown(kecamatan, 'Gagal memuat kecamatan');
            }
        });


        // ==========================================
        // EVENT KECAMATAN
        // ==========================================

        kecamatan.addEventListener('change', async function() {

            kosongkanDropdown(desa, 'Memuat desa/kelurahan...');

            if (!this.value) {
                kosongkanDropdown(desa, 'Pilih kecamatan terlebih dahulu');
                return;
            }

            try {
                const code = this.selectedOptions[0].dataset.code;

                const data = await ambilWilayah(
                    `${wilayahAPI}/desa/${code}`
                );

                isiDropdown(desa, data, 'Pilih Desa/Kelurahan');

            } catch (error) {
                console.error(error);
                kosongkanDropdown(desa, 'Gagal memuat desa/kelurahan');
            }
        });


        // ==========================================
        // VALIDASI SEBELUM SUBMIT
        // ==========================================

        form.addEventListener('submit', function(event) {

            if (form.dataset.wilayahError === 'true') {
                event.preventDefault();
                alert('Data wilayah gagal dimuat. Silakan refresh halaman.');
                return;
            }

            if (
                !provinsi.value ||
                !kota.value ||
                !kecamatan.value ||
                !desa.value
            ) {
                event.preventDefault();

                alert(
                    'Silakan lengkapi Provinsi, Kabupaten/Kota, Kecamatan, dan Desa/Kelurahan.'
                );
            }
        });
    }


    // ==========================================
    // INISIALISASI SEMUA FORM ALAMAT
    // ==========================================

    document.addEventListener('DOMContentLoaded', function() {

        document.querySelectorAll('.address-form-wilayah').forEach(function(form) {
            prosesFormWilayah(form);
        });

    });
</script>
@endpush
