@extends('admin.layouts.app')

@section('title', 'Manajemen Konten Beranda | StepUp')
@section('page-heading', 'Manajemen Konten Beranda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-homepage.css') }}">
@endpush

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Konten Beranda</h4>
        <p class="text-muted mb-0">
            Kelola banner dan produk yang ditampilkan pada homepage customer.
        </p>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="row g-4">
    <form
        class="col-xl-7"
        action="{{ route('admin.homepage.update') }}"
        method="POST"
        enctype="multipart/form-data"
    >
        @csrf
        @method('PUT')

        <section class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="homepage-section-heading">
                    <span class="homepage-section-icon"><i class="bi bi-image"></i></span>
                    <div>
                        <h5 class="fw-bold mb-1">Hero Banner</h5>
                        <p class="small text-muted mb-0">Draft banner utama homepage.</p>
                    </div>
                </div>

                <div class="row g-3 mt-1">
                    <div class="col-md-6">
                        <label for="heroTitle" class="form-label">Judul</label>
                        <input id="heroTitle" type="text" class="form-control" maxlength="150"
                            name="hero[title]" value="{{ old('hero.title', $heroBanner->title ?? '') }}"
                            placeholder="Isi judul banner" data-hero-title>
                    </div>
                    <div class="col-md-6">
                        <label for="heroButton" class="form-label">Teks tombol</label>
                        <input id="heroButton" type="text" class="form-control" maxlength="80"
                            name="hero[button_text]" value="{{ old('hero.button_text', $heroBanner->button_text ?? '') }}"
                            placeholder="Isi teks tombol" data-hero-button>
                    </div>
                    <div class="col-12">
                        <label for="heroDescription" class="form-label">Deskripsi</label>
                        <textarea id="heroDescription" class="form-control" rows="3"
                            name="hero[description]" placeholder="Isi deskripsi banner"
                            data-hero-description>{{ old('hero.description', $heroBanner->description ?? '') }}</textarea>
                    </div>
                    <div class="col-md-8">
                        <label for="heroUrl" class="form-label">URL tujuan tombol</label>
                        <input id="heroUrl" type="text" class="form-control" maxlength="2048"
                            name="hero[target_url]" value="{{ old('hero.target_url', $heroBanner->target_url ?? '') }}"
                            placeholder="https:// atau /products" data-hero-url>
                    </div>
                    <div class="col-md-4">
                        <label for="heroImage" class="form-label">Gambar banner</label>
                        <input id="heroImage" type="file" class="form-control"
                            name="hero[image]" accept=".jpg,.jpeg,.png,.webp"
                            data-hero-image
                            data-existing-image="{{ $heroBanner?->image_path ? Storage::disk(config('filesystems.uploads_disk'))->url($heroBanner->image_path) : '' }}">
                        @if($heroBanner?->image_path)
                            <div class="form-text">Gambar tersimpan. Unggah gambar baru untuk menggantinya.</div>
                        @endif
                    </div>
                    <div class="col-12">
                        <input type="hidden" name="hero[is_active]" value="0">
                        <div class="form-check form-switch">
                            <input id="heroActive" class="form-check-input" type="checkbox"
                                name="hero[is_active]" value="1" data-hero-active
                                @checked(old('hero.is_active', $heroBanner?->is_active ?? false))>
                            <label class="form-check-label" for="heroActive">Tampilkan hero pada homepage</label>
                        </div>
                    </div>
                    @if($heroBanner?->image_path)
                        <div class="col-12">
                            <div class="form-check">
                                <input type="hidden" name="hero[remove_image]" value="0">
                                <input id="removeHeroImage" class="form-check-input" type="checkbox"
                                    name="hero[remove_image]" value="1">
                                <label class="form-check-label small" for="removeHeroImage">
                                    Hapus gambar tersimpan
                                </label>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <section class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="homepage-section-heading">
                    <span class="homepage-section-icon"><i class="bi bi-grid"></i></span>
                    <div>
                        <h5 class="fw-bold mb-1">Temukan Gayamu</h5>
                        <p class="small text-muted mb-0">Edit judul, deskripsi, URL, gambar, dan urutan kategori.</p>
                    </div>
                </div>

                <div class="row g-3 mt-1">
                    @forelse($categoryBanners as $index => $category)
                        <div class="col-12">
                            <article class="homepage-promo-draft">
                                <input type="hidden" name="categories[{{ $index }}][id]"
                                    value="{{ $category->id_banner }}">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Nama kategori</label>
                                        <input type="text" class="form-control" maxlength="150"
                                            name="categories[{{ $index }}][title]"
                                            value="{{ old("categories.$index.title", $category->title) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">URL tujuan</label>
                                        <input type="text" class="form-control" maxlength="2048"
                                            name="categories[{{ $index }}][target_url]"
                                            value="{{ old("categories.$index.target_url", $category->target_url ?? '/products') }}"
                                            placeholder="/products atau https://">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Deskripsi</label>
                                        <textarea class="form-control" rows="2"
                                            name="categories[{{ $index }}][description]">{{ old("categories.$index.description", $category->description) }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Gambar kategori</label>
                                        <input type="file" class="form-control"
                                            name="categories[{{ $index }}][image]"
                                            accept=".jpg,.jpeg,.png,.webp"
                                            data-existing-image="{{ $category->image_path
                                                ? (str_starts_with($category->image_path, 'images/')
                                                    ? asset($category->image_path)
                                                    : Storage::disk(config('filesystems.uploads_disk'))->url($category->image_path))
                                                : '' }}">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Urutan</label>
                                        <input type="number" min="0" max="99999" class="form-control"
                                            name="categories[{{ $index }}][sort_order]"
                                            value="{{ old("categories.$index.sort_order", $category->sort_order) }}">
                                    </div>
                                    <div class="col-md-3">
                                        <input type="hidden" name="categories[{{ $index }}][is_active]" value="0">
                                        <div class="form-check form-switch mt-4">
                                            <input class="form-check-input" type="checkbox"
                                                name="categories[{{ $index }}][is_active]" value="1"
                                                @checked(old("categories.$index.is_active", $category->is_active))>
                                            <label class="form-check-label">Tampilkan</label>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="homepage-empty-state">
                                Belum ada kategori. Jalankan migration kategori untuk membuat 4 kategori awal.
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                    <div class="homepage-section-heading mb-0">
                        <span class="homepage-section-icon"><i class="bi bi-megaphone"></i></span>
                        <div>
                            <h5 class="fw-bold mb-1">Banner Promosi</h5>
                            <p class="small text-muted mb-0">Tambahkan satu atau beberapa draft banner.</p>
                        </div>
                    </div>
                    <button type="button" class="btn btn-outline-dark btn-sm" data-add-promo>
                        <i class="bi bi-plus-lg me-1"></i> Tambah draft
                    </button>
                </div>

                <div
                    class="homepage-promo-drafts"
                    data-promo-drafts
                    data-next-promo-index="{{ $promotionBanners->count() }}"
                >
                    @forelse($promotionBanners as $index => $promotion)
                        <article class="homepage-promo-draft" data-promo-card>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-semibold mb-0" data-promo-heading>
                                    Banner promosi {{ $loop->iteration }}
                                </h6>
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                    data-remove-promo aria-label="Hapus banner promosi">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                            <input type="hidden" name="promotions[{{ $index }}][id]"
                                value="{{ $promotion->id_banner }}">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Judul</label>
                                    <input type="text" class="form-control" maxlength="150"
                                        name="promotions[{{ $index }}][title]"
                                        value="{{ old("promotions.$index.title", $promotion->title) }}"
                                        placeholder="Isi judul promosi" data-promo-title>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Teks tombol</label>
                                    <input type="text" class="form-control" maxlength="80"
                                        name="promotions[{{ $index }}][button_text]"
                                        value="{{ old("promotions.$index.button_text", $promotion->button_text) }}"
                                        placeholder="Isi teks tombol" data-promo-button>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Deskripsi</label>
                                    <textarea class="form-control" rows="2"
                                        name="promotions[{{ $index }}][description]"
                                        placeholder="Isi deskripsi promosi"
                                        data-promo-description>{{ old("promotions.$index.description", $promotion->description) }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">URL tujuan</label>
                                    <input type="text" class="form-control" maxlength="2048"
                                        name="promotions[{{ $index }}][target_url]"
                                        value="{{ old("promotions.$index.target_url", $promotion->target_url) }}"
                                        placeholder="https:// atau /products" data-promo-url>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Gambar promosi</label>
                                    <input type="file" class="form-control"
                                        name="promotions[{{ $index }}][image]"
                                        accept=".jpg,.jpeg,.png,.webp" data-promo-image
                                        data-existing-image="{{ $promotion->image_path ? Storage::disk(config('filesystems.uploads_disk'))->url($promotion->image_path) : '' }}">
                                    @if($promotion->image_path)
                                        <div class="form-text">Gambar tersimpan. Unggah untuk menggantinya.</div>
                                    @endif
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Urutan</label>
                                    <input type="number" min="0" max="99999"
                                        class="form-control" name="promotions[{{ $index }}][sort_order]"
                                        value="{{ old("promotions.$index.sort_order", $promotion->sort_order) }}">
                                </div>
                                <div class="col-12">
                                    <input type="hidden" name="promotions[{{ $index }}][is_active]" value="0">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox"
                                            name="promotions[{{ $index }}][is_active]" value="1"
                                            data-promo-active
                                            @checked(old("promotions.$index.is_active", $promotion->is_active))>
                                        <label class="form-check-label">Tampilkan banner promosi</label>
                                    </div>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="homepage-empty-state" data-promo-empty>
                            Belum ada banner promosi. Tambahkan banner untuk mengelolanya.
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        <template id="promoDraftTemplate">
            <article class="homepage-promo-draft" data-promo-card>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-semibold mb-0" data-promo-heading>Draft promosi</h6>
                    <button type="button" class="btn btn-sm btn-outline-danger" data-remove-promo
                        aria-label="Hapus draft promosi">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Judul</label>
                        <input type="text" class="form-control" maxlength="150"
                            name="promotions[__INDEX__][title]"
                            placeholder="Isi judul promosi" data-promo-title>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Teks tombol</label>
                        <input type="text" class="form-control" maxlength="80"
                            name="promotions[__INDEX__][button_text]"
                            placeholder="Isi teks tombol" data-promo-button>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" rows="2"
                            name="promotions[__INDEX__][description]"
                            placeholder="Isi deskripsi promosi" data-promo-description></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">URL tujuan</label>
                        <input type="text" class="form-control" maxlength="2048"
                            name="promotions[__INDEX__][target_url]"
                            placeholder="https:// atau /products" data-promo-url>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Gambar promosi</label>
                        <input type="file" class="form-control"
                            name="promotions[__INDEX__][image]" accept=".jpg,.jpeg,.png,.webp"
                            data-promo-image>
                    </div>
                    <div class="col-12">
                        <input type="hidden" name="promotions[__INDEX__][is_active]" value="0">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox"
                                name="promotions[__INDEX__][is_active]" value="1" data-promo-active>
                            <label class="form-check-label">Aktifkan pada pratinjau draft</label>
                        </div>
                    </div>
                </div>
                <input type="hidden" name="promotions[__INDEX__][sort_order]" value="__INDEX__">
            </article>
        </template>

        @foreach([
            'featured' => ['title' => 'Produk Unggulan', 'description' => 'Pilih produk katalog dan urutkan draft pilihan.'],
            'arrivals' => ['title' => 'New Arrivals', 'description' => 'Pilih produk terbaru yang tersedia di katalog.'],
        ] as $sectionKey => $section)
            <section class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                        @php
                            $sectionRecord = $sections->get($sectionKey);
                        @endphp
                        <div class="homepage-section-heading mb-0">
                            <span class="homepage-section-icon">
                                <i class="bi {{ $sectionKey === 'featured' ? 'bi-star' : 'bi-stars' }}"></i>
                            </span>
                            <div>
                                <h5 class="fw-bold mb-1">{{ $section['title'] }}</h5>
                                <p class="small text-muted mb-0">{{ $section['description'] }}</p>
                            </div>
                        </div>
                        <input type="hidden" name="sections[{{ $sectionKey }}][is_active]" value="0">
                        <div class="form-check form-switch">
                            <input
                                id="{{ $sectionKey }}Active"
                                class="form-check-input"
                                type="checkbox"
                                name="sections[{{ $sectionKey }}][is_active]"
                                value="1"
                                data-section-active="{{ $sectionKey }}"
                                @checked(old("sections.$sectionKey.is_active", $sectionRecord?->is_active ?? false))
                            >
                            <label class="form-check-label small" for="{{ $sectionKey }}Active">
                                Tampilkan section
                            </label>
                        </div>
                    </div>

                    <div class="mb-3" style="max-width: 220px;">
                        @if($sectionKey === 'arrivals')
                            <label for="arrivalsLimit" class="form-label">Jumlah produk</label>
                            <input id="arrivalsLimit" type="number" min="1" max="24"
                                class="form-control" name="sections[arrivals][product_limit]"
                                value="{{ old('sections.arrivals.product_limit', $sectionRecord?->product_limit ?? 4) }}"
                                data-arrivals-limit>
                        @else
                            <label for="featuredLimit" class="form-label">Jumlah produk</label>
                            <input id="featuredLimit" type="number" min="1" max="24"
                                class="form-control" name="sections[featured][product_limit]"
                                value="{{ old('sections.featured.product_limit', $sectionRecord?->product_limit ?? 4) }}">
                        @endif
                    </div>

                    @if($sectionKey === 'arrivals')
                        <p class="small text-muted">
                            Jika belum memilih produk secara manual, New Arrivals otomatis menggunakan produk terbaru dari katalog.
                        </p>
                    @endif

                    @if($products->isEmpty())
                        <div class="homepage-empty-state">
                            Belum ada produk di katalog database untuk dipilih.
                        </div>
                    @else
                        <div class="homepage-product-list">
                            @foreach($products as $product)
                                @php
                                    $setting = $sectionRecord
                                        ? $sectionProductSettings->get($sectionRecord->id_section . ':' . $product->id_produk)
                                        : null;
                                @endphp
                                <div class="homepage-product-option"
                                    data-product-option="{{ $sectionKey }}"
                                    data-product-id="{{ $product->id_produk }}"
                                    data-product-name="{{ $product->nama_sepatu }}"
                                    data-product-brand="{{ $product->merk->nama_merk ?? '' }}"
                                    data-product-price="{{ $product->harga }}"
                                    data-product-image="{{ $product->gambar ? $product->gambar_url : '' }}">
                                    <label class="homepage-product-select">
                                        <input type="checkbox" class="form-check-input"
                                            name="sections[{{ $sectionKey }}][products][{{ $product->id_produk }}][selected]"
                                            value="1" data-product-selected="{{ $sectionKey }}"
                                            @checked($setting !== null)>
                                        <span class="homepage-product-image">
                                            @if($product->gambar)
                                                <img src="{{ $product->gambar_url }}"
                                                    alt="{{ $product->nama_sepatu }}">
                                            @else
                                                <i class="bi bi-image text-secondary"></i>
                                            @endif
                                        </span>
                                        <span class="homepage-product-description">
                                            <strong>{{ $product->nama_sepatu }}</strong>
                                            <small>{{ $product->merk->nama_merk ?? 'Merek tidak tersedia' }}</small>
                                        </span>
                                    </label>
                                    <div class="homepage-product-options">
                                        <label class="small text-muted">
                                            Urutan
                                            <input type="number" min="1" class="form-control form-control-sm"
                                                name="sections[{{ $sectionKey }}][products][{{ $product->id_produk }}][sort_order]"
                                                value="{{ old("sections.$sectionKey.products.$product->id_produk.sort_order", $setting?->sort_order ?? $loop->iteration) }}"
                                                placeholder="—" data-product-order="{{ $sectionKey }}">
                                        </label>
                                        <label class="form-check form-switch small text-muted">
                                            <input type="checkbox" class="form-check-input"
                                                name="sections[{{ $sectionKey }}][products][{{ $product->id_produk }}][is_active]"
                                                value="1" data-product-active="{{ $sectionKey }}"
                                                @checked(old("sections.$sectionKey.products.$product->id_produk.is_active", $setting?->is_active ?? true))>
                                            Aktif
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        @endforeach

        <div class="d-flex flex-wrap justify-content-end gap-2">
            <button type="button" class="btn btn-outline-secondary" data-reset-draft>
                Reset
            </button>
            <button type="submit" class="btn btn-dark">
                <i class="bi bi-save me-1"></i> Simpan perubahan
            </button>
        </div>
    </form>

    <div class="col-xl-5">
        <aside class="homepage-preview card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold mb-1">Pratinjau Homepage</h5>
                        <small class="text-muted">Pratinjau sebelum menyimpan perubahan.</small>
                    </div>
                    <span class="badge text-bg-secondary">Pratinjau</span>
                </div>

                <section class="homepage-preview-hero" data-preview-hero hidden>
                    <img class="homepage-preview-hero-image" alt="" data-preview-hero-image hidden>
                    <div class="homepage-preview-hero-copy">
                        <h2 data-preview-hero-title></h2>
                        <p data-preview-hero-description></p>
                        <a class="btn btn-dark btn-sm" data-preview-hero-button hidden></a>
                    </div>
                </section>
                <div class="homepage-empty-state mb-3" data-preview-hero-empty>
                    Aktifkan dan isi draft hero untuk melihat pratinjau.
                </div>

                <section class="homepage-preview-section" data-preview-promos hidden>
                    <h6 class="fw-bold">Banner Promosi</h6>
                    <div class="row g-2" data-preview-promo-list></div>
                </section>

                <section class="homepage-preview-section" data-preview-products="featured" hidden>
                    <h6 class="fw-bold">Produk Unggulan</h6>
                    <div class="row g-2" data-preview-product-list="featured"></div>
                </section>

                <section class="homepage-preview-section" data-preview-products="arrivals" hidden>
                    <h6 class="fw-bold">New Arrivals</h6>
                    <div class="row g-2" data-preview-product-list="arrivals"></div>
                </section>

                <div class="homepage-empty-state" data-preview-empty>
                    Pilih draft aktif untuk menyusun pratinjau. Perubahan belum disimpan.
                </div>
            </div>
        </aside>
    </div>
</div>

@push('scripts')
    <script src="{{ asset('js/admin-homepage-preview.js') }}"></script>
@endpush

@endsection
