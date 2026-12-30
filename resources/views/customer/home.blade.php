@extends('layouts.customer')

@section('title', 'StepUp - Sepatu Pilihanmu')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/customer-homepage.css') }}">
@endpush

@section('content')
    @php
        $heroTitle = filled($heroBanner?->title)
            ? $heroBanner->title
            : 'Langkah Baru. Gaya Baru.';
        $heroDescription = filled($heroBanner?->description)
            ? $heroBanner->description
            : 'Temukan sepatu pilihan dengan desain, kualitas, dan kenyamanan untuk setiap langkah.';
        $heroImage = filled($heroBanner?->image_path)
            ? Storage::disk(config('filesystems.uploads_disk'))->url($heroBanner->image_path)
            : asset('images/banner/Puma Pink.jpeg');
        $heroButtonText = filled($heroBanner?->button_text)
            ? $heroBanner->button_text
            : 'Jelajahi Koleksi';
        $heroTargetUrl = filled($heroBanner?->target_url)
            ? $heroBanner->target_url
            : route('products.index');
        $fallbackCategories = [
            [
                'name' => 'Sneakers',
                'description' => 'Gaya ikonis untuk setiap hari.',
                'image' => 'images/products/Adidas Putih.jpeg',
            ],
            [
                'name' => 'Running Shoes',
                'description' => 'Ringan untuk terus bergerak.',
                'image' => 'images/products/Puma Kuning.jpeg',
            ],
            [
                'name' => 'Casual Shoes',
                'description' => 'Nyaman dari pagi hingga malam.',
                'image' => 'images/products/Puma Hitam.jpeg',
            ],
            [
                'name' => 'Sports Shoes',
                'description' => 'Temani setiap aktivitasmu.',
                'image' => 'images/products/Spezial Biru.jpeg',
            ],
        ];
        $categories = $categories->isEmpty()
            ? collect($fallbackCategories)
            : $categories;
    @endphp

    <main class="home-page">
        <section class="container home-hero-section">
            <div class="row g-0 align-items-stretch home-hero">
                <div class="col-lg-6 home-hero__content">
                    <p class="home-eyebrow">KOLEKSI STEPUP</p>
                    <h1>{{ $heroTitle }}</h1>
                    <p class="home-hero__description">{{ $heroDescription }}</p>
                    <a href="{{ $heroTargetUrl }}" class="btn home-button">
                        {{ $heroButtonText }}
                        <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                    </a>
                </div>
                <div class="col-lg-6 home-hero__visual">
                    <img src="{{ $heroImage }}" alt="{{ $heroTitle }}" fetchpriority="high">
                </div>
            </div>
        </section>

        <section class="container home-section" aria-labelledby="categories-heading">
            <div class="home-section__heading">
                <div>
                    <p class="home-eyebrow">PILIH SESUAI GAYAMU</p>
                    <h2 id="categories-heading">Temukan Gayamu</h2>
                </div>
                <a class="home-text-link" href="{{ route('products.index') }}">
                    Lihat Semua <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                </a>
            </div>

            <div class="row g-3 g-lg-4">
                @foreach ($categories as $category)
                    <div class="col-6 col-lg-3">
                        <a class="home-category-card" href="{{ $category['target_url'] ?? route('products.index') }}">
                            <span class="home-category-card__image">
                                <img
                                    src="{{ $category['image_url'] ?? asset($category['image']) }}"
                                    alt="{{ $category['name'] }}"
                                    loading="lazy"
                                >
                            </span>
                            <span class="home-category-card__body">
                                <span class="home-category-card__title">{{ $category['name'] }}</span>
                                <span class="home-category-card__description">{{ $category['description'] }}</span>
                            </span>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="container home-section" aria-labelledby="featured-heading">
            <div class="home-section__heading">
                <div>
                    <p class="home-eyebrow">DIPILIH UNTUKMU</p>
                    <h2 id="featured-heading">Pilihan Sepatu Terbaik</h2>
                </div>
                <a class="home-text-link" href="{{ route('products.index') }}">
                    Lihat Semua <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                </a>
            </div>

            @if ($featuredProducts->isNotEmpty())
                <div class="row g-3 g-md-4">
                    @foreach ($featuredProducts as $product)
                        <div class="col-6 col-md-6 col-lg-3">
                            <article class="home-product-card">
                                <a
                                    class="home-product-card__image"
                                    href="{{ route('products.show', $product->slug) }}"
                                    aria-label="Lihat {{ $product->nama_sepatu }}"
                                >
                                    <img
                                        src="{{ $product->gambar
                                            ? $product->gambar_url
                                            : asset('images/products/Adidas Putih.jpeg') }}"
                                        alt="{{ $product->nama_sepatu }}"
                                        loading="lazy"
                                    >
                                </a>
                                <div class="home-product-card__body">
                                    <p class="home-product-card__brand">
                                        {{ $product->merk?->nama_merk ?? 'StepUp' }}
                                    </p>
                                    <h3>
                                        <a href="{{ route('products.show', $product->slug) }}">
                                            {{ $product->nama_sepatu }}
                                        </a>
                                    </h3>
                                    <p class="home-product-card__price">
                                        Rp {{ number_format($product->harga, 0, ',', '.') }}
                                    </p>
                                    <a
                                        class="home-product-card__link"
                                        href="{{ route('products.show', $product->slug) }}"
                                    >
                                        Lihat Detail <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="home-empty-state">Koleksi pilihan akan segera hadir.</p>
            @endif
        </section>

        <section class="container home-promo-section" aria-label="Promosi StepUp">
            @forelse ($promotionBanners as $banner)
                <article class="row g-0 align-items-stretch home-promo">
                    <div class="col-lg-6 home-promo__image">
                        <img
                            src="{{ Storage::disk(config('filesystems.uploads_disk'))->url($banner->image_path) }}"
                            alt="{{ $banner->title }}"
                            loading="lazy"
                        >
                    </div>
                    <div class="col-lg-6 home-promo__content">
                        <p class="home-eyebrow">KENYAMANAN SETIAP HARI</p>
                        <h2>{{ $banner->title ?: 'Find Your Everyday Comfort' }}</h2>
                        <p>
                            {{ $banner->description ?: 'Temukan sepatu nyaman yang mudah dipadukan untuk menemani aktivitasmu.' }}
                        </p>
                        <a
                            class="btn home-button"
                            href="{{ $banner->target_url ?: route('products.index') }}"
                        >
                            {{ $banner->button_text ?: 'Temukan Pilihan' }}
                            <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                        </a>
                    </div>
                </article>
            @empty
                <article class="row g-0 align-items-stretch home-promo">
                    <div class="col-lg-6 home-promo__image">
                        <img
                            src="{{ asset('images/banner/Puma Pink.jpeg') }}"
                            alt="Koleksi sepatu StepUp"
                            loading="lazy"
                        >
                    </div>
                    <div class="col-lg-6 home-promo__content">
                        <p class="home-eyebrow">KENYAMANAN SETIAP HARI</p>
                        <h2>Find Your Everyday Comfort</h2>
                        <p>
                            Temukan sepatu nyaman yang mudah dipadukan untuk menemani aktivitasmu.
                        </p>
                        <a class="btn home-button" href="{{ route('products.index') }}">
                            Temukan Pilihan
                            <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                        </a>
                    </div>
                </article>
            @endforelse
        </section>

        <section class="container home-section home-section--last" aria-labelledby="arrivals-heading">
            <div class="home-section__heading">
                <div>
                    <p class="home-eyebrow">BARU DI STEPUP</p>
                    <h2 id="arrivals-heading">New Arrivals</h2>
                </div>
                <a class="home-text-link" href="{{ route('products.index') }}">
                    Lihat Semua <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                </a>
            </div>

            @if ($arrivalsProducts->isNotEmpty())
                <div class="row g-3 g-md-4">
                    @foreach ($arrivalsProducts as $product)
                        <div class="col-6 col-md-6 col-lg-3">
                            <article class="home-product-card">
                                <a
                                    class="home-product-card__image"
                                    href="{{ route('products.show', $product->slug) }}"
                                    aria-label="Lihat {{ $product->nama_sepatu }}"
                                >
                                    <img
                                        src="{{ $product->gambar
                                            ? $product->gambar_url
                                            : asset('images/products/Adidas Putih.jpeg') }}"
                                        alt="{{ $product->nama_sepatu }}"
                                        loading="lazy"
                                    >
                                </a>
                                <div class="home-product-card__body">
                                    <p class="home-product-card__brand">
                                        {{ $product->merk?->nama_merk ?? 'StepUp' }}
                                    </p>
                                    <h3>
                                        <a href="{{ route('products.show', $product->slug) }}">
                                            {{ $product->nama_sepatu }}
                                        </a>
                                    </h3>
                                    <p class="home-product-card__price">
                                        Rp {{ number_format($product->harga, 0, ',', '.') }}
                                    </p>
                                    <a
                                        class="home-product-card__link"
                                        href="{{ route('products.show', $product->slug) }}"
                                    >
                                        Lihat Detail <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="home-empty-state">Produk terbaru akan segera hadir.</p>
            @endif
        </section>
    </main>
@endsection
